<?php
final class CompteController
{
    public function __construct(private ReservationModele $modele) {}

    public function connecter(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['client'] = $id;
        $_SESSION['activite'] = time();
        $_SESSION['jeton_csrf_reservation'] = bin2hex(random_bytes(32));
    }

    public function traiter(): ?string
    {
        if (isset($_SESSION['client'])) {
            if (time() - ($_SESSION['activite'] ?? 0) >= 1800) {
                unset($_SESSION['client'], $_SESSION['activite']);
                session_regenerate_id(true);
            } else {
                $_SESSION['activite'] = time();
            }
        }
        if (!isset($_POST['compte'])) {
            return null;
        }
        $jeton = $_POST['jeton_compte'] ?? null;
        if (!is_string($jeton) || !hash_equals($_SESSION['jeton_csrf_reservation'], $jeton)) {
            http_response_code(403);
            exit('Formulaire expiré. Rechargez la page.');
        }
        if ($_POST['compte'] === 'sortir') {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: reservation.php', true, 303);
            exit;
        }
        if (in_array($_POST['compte'], ['modifier','annuler'], true)) {
            if (!isset($_SESSION['client'])) {
                return 'Session expirée. Reconnectez-vous pour réessayer.';
            }
            try {
                $id = filter_var($_POST['reservation'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id < 1) {
                    throw new DomainException('Réservation inconnue.');
                }
                $this->modele->changerReservation($_SESSION['client'], $id, $_POST['compte'], $_POST);
                $_SESSION['confirmation'] = $_POST['compte'] === 'annuler'
                    ? 'Réservation annulée.' : 'Modifications enregistrées. Votre demande reste en attente.';
            } catch (DomainException $e) {
                $_SESSION['erreur_action'] = $e->getMessage();
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $_SESSION['erreur_action'] = 'Enregistrement impossible. Veuillez réessayer.';
            }
            header('Location: reservation.php?mes=1', true, 303);
            exit;
        }
        $email = $_POST['email'] ?? null;
        $mdp = $_POST['mot_de_passe'] ?? null;
        if (is_string($email) && is_string($mdp) && strlen($mdp) <= 72) {
            $id = $this->modele->authentifierClient(trim($email), $mdp);
            if ($id !== null) {
                $this->connecter($id);
                header('Location: reservation.php?mes=1', true, 303);
                exit;
            }
        }
        return 'Adresse e-mail ou mot de passe incorrect.';
    }
}
