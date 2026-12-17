<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/PreparationModele.php';

final class PreparationService
{
    public const DUREE_SECONDES = 3600;

    public function __construct(private PreparationModele $modele) {}

    // Chaque énigme emporte tous ses accessoires requis. Les objets indépendants sont facultatifs.
    private function kits(array $stock): array
    {
        $kits = [];
        foreach ($stock['enigmes'] as $id => $e) {
            // Un seul exemplaire conforme de chaque matériel requis par l’énigme.
            $materiel = [];
            foreach ($stock['articles'] as $a) {
                if ($a->enigme === $id && $a->disponible()) {
                    $materiel[$a->nom] ??= $a;
                }
            }
            if ($e['id_mallette'] === null && $materiel && !array_diff_key($stock['requis'][$id], $materiel)) {
                $kits[$id] = array_column($materiel, null, 'id');
            }
        }
        return $kits;
    }

    private function compatible(array $stock, array $seance, Mallette $m): bool
    {
        if (!$m->valide()) {
            return false;
        }
        $debut = strtotime($seance['date_jeu'].' '.$seance['heure_debut']);
        foreach ($stock['seances'] as $autre) {
            if ($autre['id_seance'] != $seance['id_seance'] && (int)$autre['id_mallette'] === $m->id
                && abs(strtotime($autre['date_jeu'].' '.$autre['heure_debut']) - $debut) < self::DUREE_SECONDES) {
                return false;
            }
        }
        return true;
    }

    public function consulter(): array
    {
        $stock = $this->modele->inventaire();
        $stock['kits'] = $this->kits($stock);
        foreach ($stock['seances'] as $id => $s) {
            $stock['seances'][$id]['options'] = array_filter($stock['mallettes'],
                fn($m) => $this->compatible($stock, $s, $m));
        }
        return $stock;
    }

    public function creer(int $scenario, array $enigmes, array $extras): int
    {
        return $this->modele->transaction(function ($stock) use ($scenario, $enigmes, $extras) {
            if (!isset($stock['scenarios'][$scenario]) || !$enigmes) {
                throw new DomainException('Choisis un thème et au moins une énigme.');
            }
            $kits = $this->kits($stock);
            $articles = [];
            foreach ($enigmes as $id) {
                if (!isset($kits[$id])) {
                    throw new DomainException('Une énigme ou son matériel est indisponible.');
                }
                $articles += $kits[$id];
            }
            foreach ($extras as $id) {
                $a = $stock['articles'][$id] ?? null;
                if (!$a || !$a->disponible() || $a->enigme !== null) {
                    throw new DomainException('Accessoire indisponible.');
                }
                $articles[$id] = $a;
            }
            return $this->modele->creer($scenario, $enigmes, $articles);
        });
    }

    // Valider le planning final en une fois pour autoriser une permutation.
    public function confirmer(array $changements): void
    {
        $this->modele->transaction(function ($stock) use ($changements) {
            foreach ($changements as $id => $choix) {
                $s = $stock['seances'][$id] ?? null;
                if (!$s || (int)$s['id_mallette'] !== $choix['ancienne']) {
                    throw new DomainException('Le planning a changé. Recharge les séances avant de réessayer.');
                }
                $stock['seances'][$id]['id_mallette'] = $choix['nouvelle'];
            }
            foreach ($changements as $id => $choix) {
                if ($choix['nouvelle'] === null) {
                    continue;
                }
                $m = $stock['mallettes'][$choix['nouvelle']] ?? null;
                if (!$m || !$this->compatible($stock, $stock['seances'][$id], $m)) {
                    throw new DomainException("Séance nº $id : mallette indisponible ou invalide. Aucun changement enregistré.");
                }
            }
            foreach ($changements as $id => $choix) {
                $this->modele->affecter($id, $choix['nouvelle']);
            }
        });
    }

    public function controler(int $article, bool $conforme): void
    {
        $this->modele->transaction(function ($stock) use ($article, $conforme) {
            if (!isset($stock['articles'][$article])) {
                throw new DomainException('Accessoire introuvable.');
            }
            $this->modele->conformite($stock['articles'][$article], $conforme);
        });
    }

    public function utilisee(int $id): bool
    {
        return $this->modele->utilisee($id);
    }

    public function supprimer(int $id): void
    {
        $this->modele->transaction(function ($stock) use ($id) {
            if (!isset($stock['mallettes'][$id])) {
                throw new DomainException('Mallette introuvable.');
            }
            if ($this->utilisee($id)) {
                throw new DomainException('Suppression impossible. Une séance référence cette mallette.');
            }
            $this->modele->supprimer($id);
        });
    }
}
