<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/preparation_service.php';
require_once __DIR__ . '/../models/PreparationValidator.php';

final class PreparationController
{
    public function __construct(private PreparationService $service) {}

    public function traiter(string $methode, array $get, array $post, string $jeton): array
    {
        if ($methode !== 'POST') {
            $page = $get['page'] ?? 'seances';
            if (!in_array($page, ['seances', 'inventaire', 'creation', 'inspection'], true)) {
                throw new DomainException('Page inconnue.');
            }
            $fiche = $this->service->consulter();
            if ($page === 'inspection') {
                $id = PreparationValidator::id($get['id'] ?? null);
                $fiche['mallette'] = $fiche['mallettes'][$id] ?? throw new DomainException('Mallette introuvable.');
                $fiche['utilisee'] = $this->service->utilisee($id);
            }
            return $fiche + ['page' => $page];
        }

        if (!is_string($post['jeton'] ?? null) || !hash_equals($jeton, $post['jeton'])) {
            throw new DomainException('Formulaire expiré. Recharge la page.');
        }
        $id = fn($champ) => PreparationValidator::id($post[$champ] ?? null);
        switch ($post['action'] ?? '') {
            case 'supprimer':
                if (($post['accord'] ?? null) !== 'oui') {
                    throw new DomainException('Confirme la suppression de la mallette.');
                }
                $this->service->supprimer($id('mallette'));
                return ['redirection' => '', 'message' => 'Mallette supprimée. Les énigmes et accessoires sont de retour en stock.'];
            case 'creer':
                $numero = $this->service->creer($id('scenario'),
                    PreparationValidator::liste($post['enigmes'] ?? []),
                    PreparationValidator::liste($post['extras'] ?? []));
                return ['redirection' => '?page=inspection&id='.$numero, 'message' => 'Mallette créée. Tu peux maintenant l’affecter à une séance.'];
            case 'confirmer':
                $changements = PreparationValidator::planning($post['planning'] ?? null);
                $this->service->confirmer($changements);
                return ['redirection' => '', 'message' => $changements
                    ? 'Planning enregistré et visible par les responsables.' : 'Aucun changement.'];
            case 'controler':
                if (!in_array($post['etat'] ?? null, ['0','1'], true)) {
                    throw new DomainException('État incorrect.');
                }
                $retour = isset($post['retour']) ? '?page=inspection&id='.$id('retour') : '?page=inventaire';
                $this->service->controler($id('article'), $post['etat'] === '1');
                return ['redirection' => $retour,
                    'message' => 'État enregistré. La validité des mallettes a été recalculée.'];
            default:
                throw new DomainException('Action inconnue.');
        }
    }
}
