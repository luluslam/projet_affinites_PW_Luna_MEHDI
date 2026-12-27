<?php
// src/Controller/MainController.php
namespace App\Controller;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use App\Repository\CoeurRepository;

class ProfilController extends AbstractController
{
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = trim((string) $request->query->get('ville', ''));
        $pseudo = trim((string) $request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }



    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {

        // Charger le profil 
        $profil = $repo->find($id);
        if (!$profil || !$profil->isActif()) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        // Valeurs par défaut si aucun profil n'est connecté
        $envoye = false;
        $recu = false;
        $match = false;

        // Si un profil est connecté, vérifier les coeurs
        $profilId = $request->getSession()->get('profil_id');
        if ($profilId) {
            $moi = $repo->find($profilId);
            if ($moi && $moi->isActif()) {
                $envoye = $coeurRepo->findOneBy([
                    'emetteur' => $moi,
                    'destinataire' => $profil,
                ]) != null;

                $recu = $coeurRepo->findOneBy([
                    'emetteur' => $profil,
                    'destinataire' => $moi,
                ]) != null;

                $match = $envoye && $recu;
            }
        }

        // On renvoie la page html
        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $match,
        ]);
    }



    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];


        // Si c'est la méthode POST
        if ($request->isMethod('POST')) {

            // Vérification du jeton CSRF
            if (!$this->isCsrfTokenValid('profil_nouveau', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            // On récupère avec les getters
            $valeurs = [
                'pseudo' => trim((string) $request->request->get('pseudo', '')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
                'ville' => trim((string) $request->request->get('ville', '')),
                'description' => trim((string) $request->request->get('description', '')),
            ];

            // Pseudo
            if ($valeurs['pseudo'] == '') {
                $erreurs[] = 'Le pseudo est obligatoire.';
            } elseif (mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères.';
            } elseif ($repo->findOneBy(['pseudo' => $valeurs['pseudo']]) != null) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }

            // Ville 
            if ($valeurs['ville'] == '') {
                $erreurs[] = 'La ville est obligatoire.';
            } elseif (mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville ne doit pas dépasser 100 caractères.';
            }

            // Description
            if ($valeurs['description'] == '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            // Date de naissance
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);

            if ($date == false || $date->format('Y-m-d') != $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } else {
                $aujourdhui = new \DateTimeImmutable('today');

                if ($date > $aujourdhui) {
                    $erreurs[] = 'La date de naissance ne peut pas être dans le futur.';
                } elseif ($date > $aujourdhui->modify('-18 years')) {
                    $erreurs[] = 'Il faut avoir au moins 18 ans.';
                }
            }

            // Pas d'erreur (le tableau est vide)
            if (count($erreurs) == 0) {
                $profil = new Profil();
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($date);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->persist($profil);  // Nouvel objet donc doctrine
                $em->flush();  // Insertion

                $this->addFlash('success', sprintf('Le profil %s a bien été créé.', $profil->getPseudo()));

                // Post/Redirect/Get : un F5 ne recrée pas le profil
                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        // On renvoie la page html
        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
        ]);
    }

    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id);

        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $tokenId = 'profil_modifier_' . $id;

        // Si c'est en GET : construire valeurs à partir des getters
        $valeurs = [
            'pseudo' => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville' => $profil->getVille(),
            'description' => $profil->getDescription(),
        ];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            // On vérifie le jeton CSRF
            if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            // Si c'est en POST : construire valeurs à partir des getters
            $valeurs = [
                'pseudo' => trim((string) $request->request->get('pseudo', '')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
                'ville' => trim((string) $request->request->get('ville', '')),
                'description' => trim((string) $request->request->get('description', '')),
            ];

            // Pseudo
            if ($valeurs['pseudo'] == '') {
                $erreurs[] = 'Le pseudo est obligatoire.';
            } elseif (mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères.';
            } else {
                $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);

                // Erreur seulement si le pseudo appartient à un profil deja existant
                if ($existant != null && $existant->getId() != $profil->getId()) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé.';
                }
            }

            // Ville
            if ($valeurs['ville'] == '') {
                $erreurs[] = 'La ville est obligatoire.';
            } elseif (mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville ne doit pas dépasser 100 caractères.';
            }

            // Description
            if ($valeurs['description'] == '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            // Date de naissance
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);

            if ($date == false || $date->format('Y-m-d') != $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } else {
                $aujourdhui = new \DateTimeImmutable('today');

                if ($date > $aujourdhui) {
                    $erreurs[] = 'La date de naissance ne peut pas être dans le futur.';
                } elseif ($date > $aujourdhui->modify('-18 years')) {
                    $erreurs[] = 'Il faut avoir au moins 18 ans.';
                }
            }

            // Pas d'erreurs alors on modifie le profil
            if (count($erreurs) == 0) {
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($date);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                // flush() : l'objet est déjà suivi par Doctrine donc pas de persist()
                $em->flush();

                $this->addFlash('success', sprintf('Le profil %s a bien été modifié.', $profil->getPseudo()));

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        // On retourne la page html
        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier le profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id' => $tokenId,
        ]);
    }

    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        // Si le profil est pas connecté
        $profilId = $request->getSession()->get('profil_id');
        if ($profilId) {
            $moi = $repo->find($profilId);
        } else {
            $moi = null;
        }

        if (!$moi || !$moi->isActif()) {
            $this->addFlash('error', 'Choisissez d\'abord un profil');
            return $this->redirectToRoute('demo_connexion');
        }

        // On récupère les param de recherche
        $ville = trim((string) $request->query->get('ville', ''));
        $ageMinRaw = trim((string) $request->query->get('ageMin', ''));
        $ageMaxRaw = trim((string) $request->query->get('ageMax', ''));

        // Conversion en entier uniquement si composé de chiffres, sinon null
        if (ctype_digit($ageMinRaw)) {
            $ageMin = (int) $ageMinRaw;
        } else {
            $ageMin = null;
        }

        if (ctype_digit($ageMaxRaw)) {
            $ageMax = (int) $ageMaxRaw;
        } else {
            $ageMax = null;
        }

        $erreur = null;
        $profils = [];

        // Si l'âge minimum dépasse l'âge maximum, erreur sans lancer la recherche
        if ($ageMin != null && $ageMax == null && $ageMin > $ageMax) {
            $erreur = 'L\'âge minimum ne peut pas dépasser l\'âge maximum.';
        } else {
            // Liste des identifiants à exclure
            $exclus = [$moi->getId()];
            foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
                $exclus[] = $coeur->getDestinataire()->getId();
            }

            // On appelle la fonction que 
            $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }

        return $this->render('profil/decouvrir.html.twig', [
            'ville' => $ville,
            'ageMin' => $ageMinRaw,
            'ageMax' => $ageMaxRaw,
            'erreur' => $erreur,
            'profils' => $profils,
        ]);
    }
}