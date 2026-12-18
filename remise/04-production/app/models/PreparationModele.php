<?php
declare(strict_types=1);

require_once __DIR__ . '/entities/Mallette.php';

final class PreparationModele
{
    private int $employe;

    public function __construct(private PDO $bd, string $login, private bool $responsable = false)
    {
        $role = $responsable ? 'Responsable' : 'Preparateur';
        $q = $bd->prepare("SELECT id_employe FROM Employe JOIN $role USING(id_employe) WHERE id_ad = ?");
        $q->execute([$login]);
        $this->employe = (int)$q->fetchColumn();
        if (!$this->employe) {
            throw new DomainException('Ce rôle ne t’est pas attribué.', 403);
        }
    }

    // Sur MariaDB, les écritures concurrentes relisent les mêmes données sous verrou.
    public function transaction(callable $action): mixed
    {
        if ($this->responsable) {
            throw new DomainException('Consultation uniquement.');
        }
        $this->bd->beginTransaction();
        try {
            $resultat = $action($this->inventaire());
            $this->bd->commit();
            return $resultat;
        } catch (Throwable $e) {
            $this->bd->rollBack();
            throw $e;
        }
    }

    public function inventaire(): array
    {
        $verrou = $this->bd->inTransaction() && $this->bd->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? ' FOR UPDATE' : '';
        $lire = fn(string $sql) => $this->bd->query($sql . $verrou)->fetchAll(PDO::FETCH_ASSOC);
        $scenarios = array_column($lire('SELECT id_scenario, nom FROM Scenario ORDER BY nom'), 'nom', 'id_scenario');
        $filtre = $this->responsable ? ' AND s.id_responsable = ' . $this->employe : '';
        $seances = $lire("SELECT s.id_seance, s.id_mallette, r.id_scenario, r.date_jeu, c.heure_debut, e.nom_equipe
            FROM Seance s JOIN Reservation r ON s.id_reservation = r.id_reservation
            JOIN Statut t ON r.id_statut = t.id_statut JOIN Creneau c ON c.id_creneau = r.id_creneau
            JOIN Equipe e ON e.id_equipe = r.id_equipe
            WHERE t.nom = 'validee' AND r.date_jeu >= CURRENT_DATE $filtre
            ORDER BY r.date_jeu, c.heure_debut, s.id_seance");
        $seances = array_column($seances, null, 'id_seance');
        $boites = $lire('SELECT id_mallette, id_scenario FROM Mallette ORDER BY id_mallette');
        $enigmes = array_column($lire('SELECT id_enigme, nom_enigme, id_mallette, consigne, solution
            FROM Enigme ORDER BY nom_enigme'), null, 'id_enigme');
        $articles = $requis = [];
        foreach ($lire('SELECT id_accessoire, nom_accessoire, quantite, operationnel, id_enigme,
                            id_mallette FROM Accessoire ORDER BY nom_accessoire, id_accessoire') as $a) {
            $id = (int)$a['id_accessoire'];
            $articles[$id] = new Accessoire($id, $a['nom_accessoire'], (int)$a['quantite'],
                (bool)$a['operationnel'], $a['id_enigme'] === null ? null : (int)$a['id_enigme'],
                $a['id_mallette'] === null ? null : (int)$a['id_mallette']);
            if ($a['id_enigme'] !== null) {
                $requis[$a['id_enigme']][$a['nom_accessoire']] = true;
            }
        }
        $mallettes = [];
        foreach ($boites as $b) {
            $id = (int)$b['id_mallette'];
            $mallettes[$id] = new Mallette($id, (int)$b['id_scenario'],
                array_filter($enigmes, fn($e) => (int)$e['id_mallette'] === $id),
                array_filter($articles, fn($a) => $a->mallette === $id), $requis);
        }
        return compact('scenarios', 'seances', 'mallettes', 'articles', 'enigmes', 'requis');
    }

    // Isoler un exemplaire en conservant les métadonnées et le stock restant.
    private function isoler(Accessoire $a): void
    {
        if ($a->quantite <= 1) {
            return;
        }
        $colonnes = 'nom_accessoire, operationnel, id_enigme, id_mallette, id_cat_accessoire, commentaire';
        $this->bd->prepare("INSERT INTO Accessoire ($colonnes, quantite)
            SELECT $colonnes, quantite - 1 FROM Accessoire WHERE id_accessoire = ? AND quantite > 1")
            ->execute([$a->id]);
        $this->bd->prepare('UPDATE Accessoire SET quantite = 1 WHERE id_accessoire = ?')->execute([$a->id]);
    }

    public function creer(int $scenario, array $enigmes, array $articles): int
    {
        $this->bd->prepare('INSERT INTO Mallette (id_scenario, id_preparateur) VALUES (?, ?)')
            ->execute([$scenario, $this->employe]);
        $id = (int)$this->bd->lastInsertId();
        foreach ($articles as $article) {
            $this->isoler($article);
        }
        foreach (['Enigme' => $enigmes, 'Accessoire' => array_keys($articles)] as $table => $ids) {
            $cle = $table === 'Enigme' ? 'id_enigme' : 'id_accessoire';
            $q = $this->bd->prepare("UPDATE $table SET id_mallette = ? WHERE $cle = ? AND id_mallette IS NULL");
            foreach ($ids as $item) {
                $q->execute([$id, $item]);
                if ($q->rowCount() !== 1) {
                    throw new DomainException('Le stock a changé. Recommence la sélection.');
                }
            }
        }
        return $id;
    }

    public function conformite(Accessoire $article, bool $etat): void
    {
        $this->isoler($article);
        $this->bd->prepare('UPDATE Accessoire SET operationnel = ? WHERE id_accessoire = ?')
            ->execute([(int)$etat, $article->id]);
    }

    public function utilisee(int $id): bool
    {
        $q = $this->bd->prepare('SELECT 1 FROM Seance WHERE id_mallette = ? LIMIT 1');
        $q->execute([$id]);
        return (bool)$q->fetchColumn();
    }

    public function supprimer(int $id): void
    {
        foreach (['Accessoire', 'Enigme'] as $table) {
            $this->bd->prepare("UPDATE $table SET id_mallette = NULL WHERE id_mallette = ?")->execute([$id]);
        }
        $this->bd->prepare('DELETE FROM Mallette WHERE id_mallette = ?')->execute([$id]);
    }

    public function affecter(int $seance, ?int $mallette): void
    {
        $this->bd->prepare('UPDATE Seance SET id_mallette = ? WHERE id_seance = ?')
            ->execute([$mallette, $seance]);
    }
}
