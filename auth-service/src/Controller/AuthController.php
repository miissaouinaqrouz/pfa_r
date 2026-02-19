<?php
// =============================================================================
// AuthController - Endpoints d'inscription et de profil
// Le login est géré automatiquement par LexikJWT via security.yaml
// =============================================================================

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/auth')]
class AuthController extends AbstractController
{
    // -------------------------------------------------------------------------
    // POST /api/auth/register - Inscription d'un nouvel utilisateur
    // Accessible sans authentification (PUBLIC_ACCESS dans security.yaml)
    // -------------------------------------------------------------------------
    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        // Décoder le corps JSON de la requête
        $data = json_decode($request->getContent(), true);

        // Validation basique des champs requis
        if (empty($data['email']) || empty($data['password'])) {
            return $this->json([
                'error' => 'Les champs "email" et "password" sont requis.'
            ], 400);
        }

        // Vérifier si l'email existe déjà
        $existingUser = $entityManager->getRepository(User::class)
            ->findOneBy(['email' => $data['email']]);

        if ($existingUser) {
            return $this->json([
                'error' => 'Un utilisateur avec cet email existe déjà.'
            ], 409);
        }

        // Créer le nouvel utilisateur
        $user = new User();
        $user->setEmail($data['email']);
        $user->setRoles(['ROLE_USER']);

        // Hasher le mot de passe (bcrypt ou argon2id selon la config)
        $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
        $user->setPassword($hashedPassword);

        // Persister en base de données
        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json([
            'message' => 'Utilisateur créé avec succès.',
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles()
            ]
        ], 201);
    }

    // -------------------------------------------------------------------------
    // GET /api/auth/profile - Profil de l'utilisateur connecté
    // Nécessite un token JWT valide (IS_AUTHENTICATED_FULLY)
    // -------------------------------------------------------------------------
    #[Route('/profile', name: 'api_auth_profile', methods: ['GET'])]
    public function profile(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->json([
            'message' => 'Profil de l\'utilisateur connecté',
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles()
            ]
        ]);
    }
}