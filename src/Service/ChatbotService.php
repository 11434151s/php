<?php

namespace App\Service;

use App\Repository\ObjetRepository;
use App\Repository\ReservationRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class ChatbotService
{
    private array $knowledgeBase;
    private ?ObjetRepository $objetRepository = null;
    private ?ReservationRepository $reservationRepository = null;
    private ?RequestStack $requestStack = null;

    public function __construct()
    {
        $this->initializeKnowledgeBase();
    }

    public function setRepositories(ObjetRepository $objetRepository, ReservationRepository $reservationRepository, RequestStack $requestStack): void
    {
        $this->objetRepository = $objetRepository;
        $this->reservationRepository = $reservationRepository;
        $this->requestStack = $requestStack;
    }

    private function initializeKnowledgeBase(): void
    {
        $this->knowledgeBase = [
            // ========== OBJETS ==========
            
            // Objets disponibles
            'objets_disponibles' => [
                'keywords' => ['objet', 'objets', 'disponible', 'disponibles', 'location', 'louer', 'catalogue', 'liste', 'voir objets', 'afficher objets'],
                'response' => "Pour voir les objets disponibles, vous pouvez :\n\n" .
                    "1. Aller sur la page d'accueil (/) et scroller vers la section \"Objets disponibles\"\n" .
                    "2. Cliquer sur le bouton \"Objets\" dans le menu de navigation\n" .
                    "3. Accéder directement à la liste complète via /objet\n\n" .
                    "Chaque objet affiche son image, titre, montant de location et unité (par heure, jour, semaine, mois ou an).\n\n" .
                    "Vous pouvez cliquer sur \"Voir les détails\" pour plus d'informations sur un objet spécifique."
            ],
            
            // Créer un objet
            'creer_objet' => [
                'keywords' => ['créer objet', 'creer objet', 'ajouter objet', 'publier objet', 'nouvel objet', 'proposer objet', 'ajout objet', 'création objet'],
                'response' => "Pour créer un objet à louer, suivez ces étapes :\n\n" .
                    "1. Accédez à la page de création : /objet/new\n" .
                    "2. Remplissez le formulaire :\n" .
                    "   • Titre : obligatoire (minimum 3 caractères)\n" .
                    "   • Description : décrivez votre objet\n" .
                    "   • Catégorie : choisissez parmi (Outils, Électroménager, Mobilier, Loisirs, Autre)\n" .
                    "   • État : choisissez parmi (Neuf, Utilisé - comme neuf, Utilisé - bon état, etc.)\n" .
                    "   • Type : précisez le type d'objet\n" .
                    "   • Image : téléchargez une image (JPEG, PNG, GIF, WebP, max 5MB)\n" .
                    "   • Montant de location : prix de location\n" .
                    "   • Unité de location : heure, jour, semaine, mois ou an\n" .
                    "   • Statut : sera automatiquement \"En attente\"\n\n" .
                    "3. Les champs suivants sont remplis automatiquement :\n" .
                    "   • Date de publication : date actuelle\n" .
                    "   • Propriétaire ID : votre ID utilisateur\n" .
                    "   • Statut : \"En attente\" par défaut\n\n" .
                    "4. Cliquez sur \"Créer\" pour enregistrer votre objet"
            ],
            
            // Modifier un objet
            'modifier_objet' => [
                'keywords' => ['modifier objet', 'éditer objet', 'editer objet', 'changer objet', 'mettre à jour objet', 'update objet'],
                'response' => "Pour modifier un objet existant :\n\n" .
                    "1. Allez sur la liste des objets : /objet\n" .
                    "2. Trouvez l'objet que vous voulez modifier\n" .
                    "3. Cliquez sur le bouton \"Modifier\"\n" .
                    "4. Modifiez les champs souhaités dans le formulaire\n" .
                    "5. Pour l'image :\n" .
                    "   • Si vous téléchargez une nouvelle image, l'ancienne sera supprimée\n" .
                    "   • Si vous ne téléchargez pas d'image, l'ancienne sera conservée\n" .
                    "6. Cliquez sur \"Enregistrer\" pour sauvegarder les modifications"
            ],
            
            // Supprimer un objet
            'supprimer_objet' => [
                'keywords' => ['supprimer objet', 'effacer objet', 'retirer objet', 'enlever objet', 'delete objet', 'suppression objet'],
                'response' => "Pour supprimer un objet :\n\n" .
                    "1. Allez sur la liste des objets : /objet\n" .
                    "2. Trouvez l'objet que vous voulez supprimer\n" .
                    "3. Cliquez sur le bouton \"Supprimer\"\n" .
                    "4. Confirmez la suppression\n\n" .
                    "⚠️ Attention : Cette action est irréversible. L'objet et son image seront définitivement supprimés."
            ],
            
            // Rechercher des objets
            'rechercher_objets' => [
                'keywords' => ['rechercher', 'chercher', 'trouver objet', 'recherche', 'filtre', 'filtrer', 'barre de recherche'],
                'response' => "Pour rechercher et filtrer des objets :\n\n" .
                    "1. Allez sur la page des objets : /objet\n" .
                    "2. Utilisez la barre de recherche pour chercher par :\n" .
                    "   • Titre de l'objet\n" .
                    "   • Description\n" .
                    "   • Type d'objet\n\n" .
                    "3. Utilisez les filtres :\n" .
                    "   • Filtre par catégorie : Outils, Électroménager, Mobilier, Loisirs, Autre\n" .
                    "   • Filtre par statut : En attente, Disponible, Indisponible\n\n" .
                    "4. Les résultats s'affichent automatiquement dans le tableau"
            ],
            
            // Détails d'un objet
            'details_objet' => [
                'keywords' => ['détails objet', 'details objet', 'voir objet', 'info objet', 'information objet', 'fiche objet'],
                'response' => "Pour voir les détails d'un objet :\n\n" .
                    "1. Depuis la page d'accueil : cliquez sur \"Voir les détails\" sous l'objet\n" .
                    "2. Depuis la liste des objets : cliquez sur \"Voir\" dans le tableau\n" .
                    "3. L'URL est : /objet/{id}/details\n\n" .
                    "La page de détails affiche :\n" .
                    "• Image de l'objet (grande taille)\n" .
                    "• Titre et description complète\n" .
                    "• Catégorie, État, Type\n" .
                    "• Montant de location avec unité (DT)\n" .
                    "• Statut de l'objet\n" .
                    "• Bouton \"Réserver cet objet\" pour créer une réservation"
            ],
            
            // Upload d'image objet
            'image_objet' => [
                'keywords' => ['image', 'photo', 'photo objet', 'image objet', 'télécharger image', 'upload image', 'ajouter photo'],
                'response' => "Pour ajouter une image à un objet :\n\n" .
                    "1. Lors de la création ou modification d'un objet\n" .
                    "2. Cliquez sur le champ \"Image\" (type fichier)\n" .
                    "3. Sélectionnez une image depuis votre ordinateur\n" .
                    "4. Formats acceptés : JPEG, PNG, GIF, WebP\n" .
                    "5. Taille maximale : 5 MB\n\n" .
                    "Si vous ne téléchargez pas d'image :\n" .
                    "• Une image par défaut (placeholder.svg) sera utilisée\n\n" .
                    "L'image est stockée dans : /public/uploads/objets/\n" .
                    "Le nom du fichier est sécurisé automatiquement"
            ],
            
            // ========== RÉSERVATIONS ==========
            
            // Créer une réservation
            'creer_reservation' => [
                'keywords' => ['réserver', 'reserver', 'créer réservation', 'creer reservation', 'nouvelle réservation', 'faire réservation'],
                'response' => "Pour créer une réservation, suivez ces étapes :\n\n" .
                    "1. Trouvez un objet disponible et cliquez sur \"Voir les détails\"\n" .
                    "2. Sur la page de détails, cliquez sur \"Réserver cet objet\"\n" .
                    "3. Vous serez redirigé vers : /reservation/new?objet_id={id}\n" .
                    "4. Remplissez le formulaire :\n" .
                    "   • Objet : pré-rempli si vous venez de la page détails\n" .
                    "   • Date de début : sélectionnez la date\n" .
                    "   • Heure de début : sélectionnez l'heure\n" .
                    "   • Date de fin : sélectionnez la date\n" .
                    "   • Heure de fin : sélectionnez l'heure\n" .
                    "   • Statut : automatiquement \"En attente\"\n\n" .
                    "5. Le prix total est calculé automatiquement en temps réel\n" .
                    "6. La date de réservation est remplie automatiquement\n" .
                    "7. Après validation, vous serez redirigé vers la page de paiement"
            ],
            
            // Modifier une réservation
            'modifier_reservation' => [
                'keywords' => ['modifier réservation', 'modifier reservation', 'éditer réservation', 'changer réservation'],
                'response' => "Pour modifier une réservation :\n\n" .
                    "1. Allez sur la liste des réservations : /reservation (admin)\n" .
                    "2. Trouvez la réservation à modifier\n" .
                    "3. Cliquez sur \"Modifier\"\n" .
                    "4. Modifiez les dates, heures ou autres champs\n" .
                    "5. Cliquez sur \"Enregistrer\"\n\n" .
                    "Note : Vous ne pouvez pas modifier la date de réservation (créée automatiquement)"
            ],
            
            // Liste des réservations (admin)
            'liste_reservations' => [
                'keywords' => ['liste réservations', 'liste reservations', 'toutes réservations', 'gérer réservations', 'admin réservations'],
                'response' => "Pour voir toutes les réservations (admin) :\n\n" .
                    "1. Accédez à : /reservation\n" .
                    "2. Le tableau affiche :\n" .
                    "   • Image miniature de l'objet\n" .
                    "   • Nom de l'objet\n" .
                    "   • Date et heure de début\n" .
                    "   • Date et heure de fin\n" .
                    "   • Statut (modifiable via combobox)\n\n" .
                    "3. Les réservations sont triées par date décroissante (plus récentes en haut)\n" .
                    "4. Vous pouvez modifier le statut directement depuis le tableau :\n" .
                    "   • En attente\n" .
                    "   • Confirmé\n" .
                    "   • Refusé"
            ],
            
            // Mes réservations (client)
            'mes_reservations' => [
                'keywords' => ['mes réservations', 'mes reservations', 'mes locations', 'voir réservations', 'mes commandes'],
                'response' => "Pour voir vos réservations :\n\n" .
                    "1. Sur la page d'accueil (/), scrollez vers la section \"Mes réservations\" (#reservations)\n" .
                    "2. Ou cliquez sur \"Mes réservations\" dans le menu de navigation\n\n" .
                    "La section affiche vos réservations en carrousel avec :\n" .
                    "• Image de l'objet réservé\n" .
                    "• Titre de l'objet\n" .
                    "• Dates et heures de début et fin\n" .
                    "• Statut (avec badge coloré)\n" .
                    "• Montant de location\n" .
                    "• Boutons d'action :\n" .
                    "  - \"Payer\" (si statut = En attente)\n" .
                    "  - \"Voir les détails\" (vers la page de confirmation)"
            ],
            
            // Statut des réservations
            'statut_reservation' => [
                'keywords' => ['statut réservation', 'statut reservation', 'confirmer réservation', 'refuser réservation', 'valider réservation'],
                'response' => "Les statuts de réservation sont :\n\n" .
                    "1. **En attente** :\n" .
                    "   • Réservation créée mais pas encore confirmée\n" .
                    "   • Le paiement peut être effectué\n" .
                    "   • En attente de validation par l'administrateur\n\n" .
                    "2. **Confirmé** :\n" .
                    "   • Réservation validée par l'administrateur\n" .
                    "   • L'objet est réservé pour les dates indiquées\n\n" .
                    "3. **Refusé** :\n" .
                    "   • Réservation refusée par l'administrateur\n" .
                    "   • L'objet n'est pas réservé\n\n" .
                    "Pour modifier le statut (admin) :\n" .
                    "• Allez sur /reservation\n" .
                    "• Utilisez le combobox dans le tableau pour changer le statut"
            ],
            
            // Confirmation de réservation
            'confirmation_reservation' => [
                'keywords' => ['confirmation réservation', 'confirmation reservation', 'détails réservation', 'voir réservation'],
                'response' => "La page de confirmation de réservation affiche :\n\n" .
                    "1. Accès : /reservation/confirmation/{id}\n\n" .
                    "2. Informations affichées :\n" .
                    "   • Détails complets de la réservation\n" .
                    "   • Informations de l'objet réservé\n" .
                    "   • Dates et heures de location\n" .
                    "   • Montant total calculé\n" .
                    "   • Statut de la réservation\n\n" .
                    "3. Actions disponibles :\n" .
                    "   • \"Télécharger la facture\" : génère un PDF\n" .
                    "   • \"Mes réservations\" : retour vers la section réservations"
            ],
            
            // Calcul du prix réservation
            'calcul_prix' => [
                'keywords' => ['calcul prix', 'prix total', 'montant total', 'calculer prix', 'combien ça coûte', 'coût réservation'],
                'response' => "Le calcul du prix de location est automatique :\n\n" .
                    "1. **Sur la page de réservation** :\n" .
                    "   • Le prix est calculé en temps réel (JavaScript)\n" .
                    "   • Basé sur la durée (date/heure début et fin)\n" .
                    "   • Et l'unité de location de l'objet (heure, jour, semaine, mois, an)\n\n" .
                    "2. **Formule de calcul** :\n" .
                    "   • Durée = (DateFin + HeureFin) - (DateDebut + HeureDebut)\n" .
                    "   • Prix total = Durée × Prix unitaire\n\n" .
                    "3. **Exemple** :\n" .
                    "   • Objet : 10 DT/jour\n" .
                    "   • Durée : 3 jours\n" .
                    "   • Total : 30 DT\n\n" .
                    "Le montant total s'affiche automatiquement sur la page de paiement"
            ],
            
            // ========== PAIEMENT ==========
            
            // Paiement
            'paiement' => [
                'keywords' => ['payer', 'paiement', 'payement', 'comment payer', 'modes paiement', 'méthode paiement'],
                'response' => "Le processus de paiement :\n\n" .
                    "1. **Accès** : Après création d'une réservation, redirection automatique vers /reservation/{id}/payer\n\n" .
                    "2. **Page de paiement affiche** :\n" .
                    "   • Résumé de la réservation (panneau gauche)\n" .
                    "   • Montant total calculé automatiquement\n" .
                    "   • Détails du calcul (durée, unité, prix unitaire)\n\n" .
                    "3. **Modes de paiement disponibles** :\n" .
                    "   • **Carte bancaire** :\n" .
                    "     - Numéro de carte (13-19 chiffres)\n" .
                    "     - Date d'expiration (format MM/AA)\n" .
                    "     - CVC (3 ou 4 chiffres)\n" .
                    "     - Nom du titulaire\n" .
                    "     - Pays ou région\n\n" .
                    "   • **Espèces** :\n" .
                    "     - Pas de champs supplémentaires\n" .
                    "     - Paiement en main propre\n\n" .
                    "4. Après validation, redirection vers la page de confirmation\n" .
                    "5. Le statut de la réservation reste \"En attente\" (attente validation admin)"
            ],
            
            // Carte bancaire
            'carte_bancaire' => [
                'keywords' => ['carte bancaire', 'carte bleue', 'cb', 'visa', 'mastercard', 'numéro carte', 'cvc', 'cvv'],
                'response' => "Pour payer par carte bancaire :\n\n" .
                    "1. Sélectionnez \"Carte bancaire\" comme mode de paiement\n" .
                    "2. Remplissez les champs :\n" .
                    "   • **Numéro de carte** : 13 à 19 chiffres (espaces autorisés)\n" .
                    "   • **Date d'expiration** : Format MM/AA (ex: 12/25)\n" .
                    "   • **CVC** : 3 ou 4 chiffres (au dos de la carte)\n" .
                    "   • **Nom du titulaire** : Nom complet (minimum 2 caractères)\n" .
                    "   • **Pays ou région** : Par défaut \"Tunisie\"\n\n" .
                    "3. **Sécurité** :\n" .
                    "   • Le numéro de carte est masqué (seuls les 4 derniers chiffres sont stockés)\n" .
                    "   • Format : **** **** **** 1234\n" .
                    "   • Les données sont validées avant enregistrement\n\n" .
                    "4. Cliquez sur \"Payer\" pour valider"
            ],
            
            // Espèces
            'especes' => [
                'keywords' => ['espèces', 'especes', 'cash', 'liquide', 'paiement espèces', 'payer espèces'],
                'response' => "Pour payer en espèces :\n\n" .
                    "1. Sélectionnez \"Espèces\" comme mode de paiement\n" .
                    "2. Aucun champ supplémentaire n'est requis\n" .
                    "3. Le paiement se fera en main propre lors de la remise de l'objet\n" .
                    "4. Cliquez sur \"Payer\" pour confirmer\n\n" .
                    "Note : Le statut de la réservation reste \"En attente\" jusqu'à validation par l'administrateur"
            ],
            
            // ========== FACTURE ==========
            
            // Facture
            'facture' => [
                'keywords' => ['facture', 'télécharger facture', 'telecharger facture', 'pdf facture', 'imprimer facture', 'reçu'],
                'response' => "Pour télécharger une facture :\n\n" .
                    "1. Allez sur la page de confirmation de votre réservation : /reservation/confirmation/{id}\n" .
                    "2. Cliquez sur le bouton \"Télécharger la facture\"\n" .
                    "3. Un PDF sera généré avec :\n" .
                    "   • Informations de l'entreprise\n" .
                    "   • Informations du client\n" .
                    "   • Détails de la réservation\n" .
                    "   • Montant total avec unité\n\n" .
                    "4. **Téléchargement** :\n" .
                    "   • Une boîte de dialogue s'ouvre\n" .
                    "   • Vous choisissez l'emplacement de sauvegarde\n" .
                    "   • Nom du fichier : Facture_Reservation_{id}_{date}.pdf\n\n" .
                    "Note : La facture ne contient pas les informations de paiement (sécurité)"
            ],
            
            // ========== VALIDATION ET CONTRÔLE ==========
            
            // Validation
            'validation' => [
                'keywords' => ['validation', 'valider', 'contrôle saisie', 'controle saisie', 'erreur formulaire', 'message erreur'],
                'response' => "Le système de validation dans EcoShare :\n\n" .
                    "1. **Validation côté serveur uniquement** :\n" .
                    "   • Pas de validation HTML5 (désactivée avec novalidate)\n" .
                    "   • Toutes les validations sont effectuées par Symfony Validator\n\n" .
                    "2. **Messages d'erreur** :\n" .
                    "   • Affichés sous chaque champ en rouge\n" .
                    "   • Messages personnalisés en français\n" .
                    "   • Exemples : \"Le titre est obligatoire\", \"Le montant doit être supérieur à 0\"\n\n" .
                    "3. **Validations appliquées** :\n" .
                    "   • NotBlank/NotNull : champs obligatoires\n" .
                    "   • Length : longueur minimale/maximale\n" .
                    "   • Choice : valeurs dans une liste prédéfinie\n" .
                    "   • GreaterThan : valeurs numériques\n" .
                    "   • Email : format d'email\n" .
                    "   • Callback : validations personnalisées (ex: dates)\n\n" .
                    "4. **Où sont définies les validations** :\n" .
                    "   • Dans les entités avec annotations #[Assert\...]\n" .
                    "   • Dans les formulaires avec constraints\n" .
                    "   • Dans les contrôleurs pour validations spécifiques"
            ],
            
            // ========== ADMINISTRATION ==========
            
            // Dashboard admin
            'admin_dashboard' => [
                'keywords' => ['admin', 'administrateur', 'dashboard', 'tableau bord', 'espace admin', 'panneau admin'],
                'response' => "L'espace administrateur :\n\n" .
                    "1. **Accès** : /admin\n\n" .
                    "2. **Fonctionnalités disponibles** :\n" .
                    "   • Dashboard : Vue d'ensemble\n" .
                    "   • Gestion des objets : /objet\n" .
                    "   • Gestion des réservations : /reservation\n" .
                    "   • Validation/Refus des réservations\n" .
                    "   • Statistiques (à implémenter)\n\n" .
                    "3. **Menu admin** :\n" .
                    "   • Dashboard\n" .
                    "   • Users\n" .
                    "   • Objects (liste, réservations)\n" .
                    "   • Reviews & Reports\n" .
                    "   • Events\n" .
                    "   • Sponsors & Ads\n" .
                    "   • Statistics\n" .
                    "   • Settings"
            ],
            
            // Gérer réservations admin
            'gerer_reservations_admin' => [
                'keywords' => ['valider réservation', 'valider reservation', 'confirmer réservation', 'refuser réservation', 'gérer réservations admin'],
                'response' => "Pour gérer les réservations en tant qu'admin :\n\n" .
                    "1. Allez sur : /reservation\n" .
                    "2. Vous verrez toutes les réservations triées par date (plus récentes en haut)\n\n" .
                    "3. **Actions disponibles** :\n" .
                    "   • **Modifier le statut** :\n" .
                    "     - Utilisez le combobox dans le tableau\n" .
                    "     - Options : En attente, Confirmé, Refusé\n" .
                    "     - La modification est sauvegardée automatiquement\n\n" .
                    "   • **Voir les détails** : Cliquez sur \"Voir\"\n" .
                    "   • **Modifier** : Cliquez sur \"Modifier\"\n" .
                    "   • **Supprimer** : Cliquez sur \"Supprimer\"\n\n" .
                    "4. **Workflow recommandé** :\n" .
                    "   • Réservation créée → Statut \"En attente\"\n" .
                    "   • Après paiement → Toujours \"En attente\"\n" .
                    "   • Admin valide → Statut \"Confirmé\"\n" .
                    "   • Ou admin refuse → Statut \"Refusé\""
            ],
            
            // ========== NAVIGATION ==========
            
            // Navigation générale
            'navigation' => [
                'keywords' => ['navigation', 'menu', 'aller', 'accéder', 'page', 'où', 'ou', 'trouver', 'chercher', 'comment accéder'],
                'response' => "Guide de navigation dans EcoShare :\n\n" .
                    "**Pages principales** :\n" .
                    "• Accueil : /\n" .
                    "• Liste objets : /objet\n" .
                    "• Créer objet : /objet/new\n" .
                    "• Détails objet : /objet/{id}/details\n" .
                    "• Créer réservation : /reservation/new\n" .
                    "• Liste réservations (admin) : /reservation\n" .
                    "• Confirmation réservation : /reservation/confirmation/{id}\n" .
                    "• Paiement : /reservation/{id}/payer\n" .
                    "• Admin dashboard : /admin\n\n" .
                    "**Sections sur la page d'accueil** :\n" .
                    "• #objects : Section objets disponibles\n" .
                    "• #reservations : Section mes réservations\n\n" .
                    "**Astuces** :\n" .
                    "• Le bouton \"Objets\" scroll vers #objects\n" .
                    "• Le bouton \"Mes réservations\" scroll vers #reservations\n" .
                    "• Utilisez la recherche sur /objet pour trouver des objets"
            ],
            
            // ========== FAQ GÉNÉRALE ==========
            
            // FAQ
            'faq' => [
                'keywords' => ['faq', 'question', 'questions', 'aide', 'help', 'qu\'est-ce que', 'qu\'est ce que', 'c\'est quoi', 'comment ça marche', 'à quoi sert'],
                'response' => "EcoShare est une plateforme de location d'objets entre particuliers.\n\n" .
                    "**Fonctionnalités principales :**\n" .
                    "• Publier des objets à louer\n" .
                    "• Réserver des objets disponibles\n" .
                    "• Gérer vos réservations\n" .
                    "• Payer en ligne (carte) ou en espèces\n" .
                    "• Télécharger des factures PDF\n" .
                    "• Rechercher et filtrer des objets\n\n" .
                    "**Questions fréquentes :**\n\n" .
                    "Q: Comment créer un objet à louer ?\n" .
                    "R: Allez sur /objet/new et remplissez le formulaire.\n\n" .
                    "Q: Comment réserver un objet ?\n" .
                    "R: Cliquez sur \"Voir les détails\" puis \"Réserver cet objet\".\n\n" .
                    "Q: Comment voir mes réservations ?\n" .
                    "R: Sur la page d'accueil, section \"Mes réservations\" (#reservations).\n\n" .
                    "Q: Comment payer une réservation ?\n" .
                    "R: Après création, redirection automatique vers la page de paiement.\n\n" .
                    "Q: Comment télécharger une facture ?\n" .
                    "R: Page de confirmation → Bouton \"Télécharger la facture\".\n\n" .
                    "Q: Quels modes de paiement sont acceptés ?\n" .
                    "R: Carte bancaire et espèces.\n\n" .
                    "Q: Comment rechercher des objets ?\n" .
                    "R: Page /objet → Barre de recherche et filtres.\n\n" .
                    "Besoin d'aide sur un sujet spécifique ? Posez-moi une question !"
            ],
            
            // ========== SALUTATIONS ==========
            
            // Salutations
            'salutation' => [
                'keywords' => ['bonjour', 'salut', 'bonsoir', 'hello', 'hi', 'coucou', 'bonne journée', 'bonjour chatbot'],
                'response' => "Bonjour ! 👋\n\n" .
                    "Je suis l'assistant virtuel d'EcoShare. Je peux vous aider avec :\n" .
                    "• La création et gestion d'objets\n" .
                    "• Les réservations et paiements\n" .
                    "• La navigation dans l'application\n" .
                    "• Les fonctionnalités admin\n" .
                    "• Les questions fréquentes\n\n" .
                    "N'hésitez pas à me poser vos questions !"
            ],
            
            // Au revoir
            'aurevoir' => [
                'keywords' => ['au revoir', 'aurevoir', 'bye', 'à bientôt', 'a bientot', 'merci', 'merci beaucoup', 'merci bien'],
                'response' => "De rien ! 😊\n\n" .
                    "N'hésitez pas à revenir si vous avez d'autres questions.\n" .
                    "Bonne journée sur EcoShare !"
            ],
            
            // Par défaut
            'default' => [
                'keywords' => [],
                'response' => "Je ne suis pas sûr de comprendre votre question. 🤔\n\n" .
                    "Je peux vous aider avec :\n" .
                    "• Création et gestion d'objets\n" .
                    "• Réservations et paiements\n" .
                    "• Navigation dans l'application\n" .
                    "• Fonctionnalités admin\n" .
                    "• Questions fréquentes\n\n" .
                    "Essayez de reformuler votre question ou utilisez des mots-clés comme :\n" .
                    "\"réservation\", \"paiement\", \"objet\", \"admin\", \"facture\", \"recherche\"."
            ]
        ];
    }

    public function getResponse(string $userMessage): string
    {
        $userMessage = mb_strtolower(trim($userMessage), 'UTF-8');
        
        // Vérifier d'abord les catégories spéciales qui nécessitent des données réelles
        if ($this->isListingRequest($userMessage)) {
            return $this->handleListingRequest($userMessage);
        }
        
        // Vérifier chaque catégorie
        foreach ($this->knowledgeBase as $category => $data) {
            foreach ($data['keywords'] as $keyword) {
                if (mb_strpos($userMessage, mb_strtolower($keyword, 'UTF-8')) !== false) {
                    return $data['response'];
                }
            }
        }
        
        // Si aucune correspondance, retourner la réponse par défaut
        return $this->knowledgeBase['default']['response'];
    }

    private function isListingRequest(string $message): bool
    {
        // Mots-clés pour le listing des objets
        $objetsListingKeywords = [
            'lister objets', 'liste objets', 'afficher objets', 'montrer objets',
            'lister les objets', 'liste des objets', 'afficher les objets', 'montrer les objets',
            'lister les objets disponibles', 'liste des objets disponibles', 'afficher les objets disponibles',
            'objets disponibles liste', 'liste objets disponibles', 'voir liste objets',
            'lister objets disponibles', 'liste objets disponibles'
        ];
        
        // Mots-clés pour le listing des réservations
        $reservationsListingKeywords = [
            'lister réservations', 'liste réservations', 'afficher réservations', 'montrer réservations',
            'lister mes réservations', 'liste mes réservations', 'afficher mes réservations', 'montrer mes réservations',
            'mes réservations liste', 'voir mes réservations', 'voir liste réservations', 'voir liste reservations'
        ];
        
        $messageLower = mb_strtolower($message, 'UTF-8');
        
        // Vérifier les mots-clés de listing (priorité haute)
        foreach ($objetsListingKeywords as $keyword) {
            if (mb_strpos($messageLower, mb_strtolower($keyword, 'UTF-8')) !== false) {
                return true;
            }
        }
        
        foreach ($reservationsListingKeywords as $keyword) {
            if (mb_strpos($messageLower, mb_strtolower($keyword, 'UTF-8')) !== false) {
                return true;
            }
        }
        
        // Vérifier aussi avec regex pour les patterns comme "lister les objets" (même avec des mots entre)
        // Exemple : "Lister les objets disponibles" -> détecte "lister" + "objets"
        if (preg_match('/(lister|liste|afficher|montrer).*?(objet|objets|réservation|reservation|reservations)/i', $message)) {
            // S'assurer que ce n'est pas une question "comment" ou "où"
            if (mb_strpos($messageLower, 'comment') === false && 
                mb_strpos($messageLower, 'où') === false &&
                mb_strpos($messageLower, 'ou') === false) {
                return true;
            }
        }
        
        return false;
    }

    private function handleListingRequest(string $message): string
    {
        if (!$this->objetRepository || !$this->reservationRepository || !$this->requestStack) {
            return "Désolé, je ne peux pas accéder aux données en ce moment. Veuillez réessayer plus tard.";
        }

        // Détecter si c'est pour les objets ou les réservations
        $objetsKeywords = ['objet', 'objets'];
        $reservationsKeywords = ['réservation', 'reservation', 'reservations'];
        
        $isObjets = false;
        $isReservations = false;
        
        foreach ($objetsKeywords as $keyword) {
            if (mb_strpos($message, mb_strtolower($keyword, 'UTF-8')) !== false) {
                $isObjets = true;
                break;
            }
        }
        
        foreach ($reservationsKeywords as $keyword) {
            if (mb_strpos($message, mb_strtolower($keyword, 'UTF-8')) !== false) {
                $isReservations = true;
                break;
            }
        }

        if ($isObjets) {
            return $this->listObjetsDisponibles();
        } elseif ($isReservations) {
            return $this->listMesReservations();
        }
        
        return $this->knowledgeBase['default']['response'];
    }

    private function listObjetsDisponibles(): string
    {
        $objets = $this->objetRepository->findBy(['Statut' => 'Disponible'], ['DatePublication' => 'DESC'], 10);
        
        if (empty($objets)) {
            return "Il n'y a actuellement aucun objet disponible.\n\n" .
                   "Vous pouvez créer un objet en allant sur : /objet/new\n" .
                   "Ou voir tous les objets sur : /objet";
        }

        $request = $this->requestStack->getCurrentRequest();
        $baseUrl = $request ? $request->getSchemeAndHttpHost() : '';
        
        $response = "Voici les objets disponibles :\n\n";
        
        foreach ($objets as $index => $objet) {
            $response .= ($index + 1) . ". ";
            
            // Emoji selon la catégorie
            $emoji = $this->getCategoryEmoji($objet->getCategorie());
            $response .= $emoji . " " . $objet->getTitre() . "\n";
            
            if ($objet->getMontantLocation()) {
                $response .= "   💰 Prix : " . $objet->getMontantLocation() . " DT";
                if ($objet->getUniteLocation()) {
                    $response .= " / " . $objet->getUniteLocation();
                }
                $response .= "\n";
            }
            
            if ($objet->getCategorie()) {
                $response .= "   📁 Catégorie : " . $objet->getCategorie() . "\n";
            }
            
            $response .= "   🔗 [Voir les détails](" . $baseUrl . "/objet/" . $objet->getId() . "/details)\n\n";
        }
        
        $response .= "💡 **Pour voir tous les objets** : /objet\n";
        $response .= "💡 **Pour créer un objet** : /objet/new";
        
        return $response;
    }

    private function listMesReservations(): string
    {
        // Récupérer l'ID utilisateur depuis la session
        $request = $this->requestStack->getCurrentRequest();
        $session = $request ? $request->getSession() : null;
        $userId = $session ? $session->get('user_id', null) : null;
        
        // Pour l'instant, récupérer toutes les réservations (à adapter selon votre logique)
        $reservations = $this->reservationRepository->findBy([], ['DateReservation' => 'DESC'], 10);
        
        if (empty($reservations)) {
            return "Vous n'avez actuellement aucune réservation.\n\n" .
                   "Pour réserver un objet :\n" .
                   "1. Allez sur la page d'accueil (/)\n" .
                   "2. Parcourez les objets disponibles\n" .
                   "3. Cliquez sur \"Voir les détails\" puis \"Réserver cet objet\"\n\n" .
                   "Ou allez directement sur : /reservation/new";
        }

        $baseUrl = $request ? $request->getSchemeAndHttpHost() : '';
        
        $response = "Voici vos réservations :\n\n";
        
        foreach ($reservations as $index => $reservation) {
            $response .= ($index + 1) . ". ";
            
            $objet = $reservation->getObjet();
            if ($objet) {
                $response .= "📦 " . $objet->getTitre() . "\n";
            } else {
                $response .= "📦 Objet (ID: " . ($reservation->getObjet() ? $reservation->getObjet()->getId() : 'N/A') . ")\n";
            }
            
            if ($reservation->getDateDebut()) {
                $response .= "   📅 Du : " . $reservation->getDateDebut()->format('d/m/Y');
                if ($reservation->getHeureDebut()) {
                    $response .= " à " . $reservation->getHeureDebut()->format('H:i');
                }
                $response .= "\n";
            }
            
            if ($reservation->getDateFin()) {
                $response .= "   📅 Au : " . $reservation->getDateFin()->format('d/m/Y');
                if ($reservation->getHeureFin()) {
                    $response .= " à " . $reservation->getHeureFin()->format('H:i');
                }
                $response .= "\n";
            }
            
            if ($reservation->getStatut()) {
                $statutEmoji = $this->getStatutEmoji($reservation->getStatut());
                $response .= "   " . $statutEmoji . " Statut : " . $reservation->getStatut() . "\n";
            }
            
            if ($objet && $objet->getMontantLocation()) {
                $response .= "   💰 Prix : " . $objet->getMontantLocation() . " DT";
                if ($objet->getUniteLocation()) {
                    $response .= " / " . $objet->getUniteLocation();
                }
                $response .= "\n";
            }
            
            $response .= "   🔗 [Voir les détails](" . $baseUrl . "/reservation/confirmation/" . $reservation->getId() . ")\n";
            
            if ($reservation->getStatut() === 'En attente') {
                $response .= "   💳 [Payer](" . $baseUrl . "/reservation/" . $reservation->getId() . "/payer)\n";
            }
            
            $response .= "\n";
        }
        
        $response .= "💡 **Pour voir toutes vos réservations** : Allez sur la page d'accueil (/) et scrollez vers #reservations\n";
        $response .= "💡 **Pour créer une nouvelle réservation** : /reservation/new";
        
        return $response;
    }

    private function getCategoryEmoji(?string $categorie): string
    {
        $emojis = [
            'Outils' => '🔧',
            'Electroménager' => '🏠',
            'Électroménager' => '🏠',
            'Mobilier' => '🛋️',
            'Loisirs' => '🎮',
            'Autre' => '📦'
        ];
        
        return $emojis[$categorie] ?? '📦';
    }

    private function getStatutEmoji(?string $statut): string
    {
        $emojis = [
            'En attente' => '⏳',
            'Confirmé' => '✅',
            'Refusé' => '❌'
        ];
        
        return $emojis[$statut] ?? '📋';
    }

    public function getSuggestions(): array
    {
        return [
            "Lister les objets disponibles",
            "Lister mes réservations",
            "Comment réserver un objet ?",
            "Comment payer une réservation ?",
            "Comment créer un objet ?",
            "Comment rechercher des objets ?",
            "Comment télécharger une facture ?",
            "Quels sont les modes de paiement ?",
            "Comment voir mes réservations ?",
            "Comment calculer le prix d'une location ?"
        ];
    }
}
