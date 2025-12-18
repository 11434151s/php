<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\SignupType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
       
        $error = $authenticationUtils->getLastAuthenticationError();
        
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/signup', name: 'signup')]
    public function signup(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        // If user is already logged in, redirect them
        if ($this->getUser()) {
            return $this->redirectToRoute('home');
        }

        $user = new User();
        $form = $this->createForm(SignupType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    // Hash the password
                    $plainPassword = $form->get('password')->getData();
                    if ($plainPassword) {
                        $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
                        $user->setPassword($hashedPassword);
                    }
                    $user->setRoles(['ROLE_USER']);

                    $entityManager->persist($user);
                    $entityManager->flush();

                    $this->addFlash('success', 'Votre compte a été créé avec succès ! Vous pouvez maintenant vous connecter.');

                    return $this->redirectToRoute('login');
                } catch (\Exception $e) {
                    // Log the full error for debugging
                    error_log('Signup error: ' . $e->getMessage() . ' - ' . $e->getTraceAsString());
                    $this->addFlash('error', 'Une erreur est survenue lors de la création du compte. Veuillez réessayer.');
                }
            } else {
                // Afficher les erreurs de validation
                $errors = [];
                
                // Erreurs globales du formulaire
                foreach ($form->getErrors() as $error) {
                    $errors[] = $error->getMessage();
                }
                
                // Erreurs de chaque champ
                foreach ($form->all() as $child) {
                    if (!$child->isValid()) {
                        foreach ($child->getErrors() as $error) {
                            $fieldName = $child->getName();
                            // Traduire les noms de champs pour un meilleur affichage
                            $fieldLabels = [
                                'firstName' => 'Prénom',
                                'lastName' => 'Nom',
                                'email' => 'Email',
                                'password' => 'Mot de passe',
                            ];
                            $label = $fieldLabels[$fieldName] ?? $fieldName;
                            $errors[] = $label . ': ' . $error->getMessage();
                        }
                    }
                }
                
                // Afficher toutes les erreurs
                foreach ($errors as $errorMsg) {
                    $this->addFlash('error', $errorMsg);
                }
            }
        }

        return $this->render('signup.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/logout', name: 'logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}

