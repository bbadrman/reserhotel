<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\PaginationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class AdminUserController extends AbstractController
{
    #[Route('/admin/users/{page<\d+>?1}', name: 'admin_users_index')]
    public function index(UserRepository $repo, int $page, PaginationService $pagination): Response
    {
        $pagination->setEntityClass(User::class)
                   ->setPage($page);

        return $this->render('admin/user/index.html.twig', [
            'pagination' => $pagination
        ]);
    }

    #[Route('/admin/user/{id}/edit', name: 'admin_user_edit')]
    public function edit(User $user, Request $request, EntityManagerInterface $manager): Response
    {
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($user);
            $manager->flush();

            $this->addFlash('success', "Les modifications de l'utilisateur <strong>{$user->getFirstName()}</strong> ont bien été enregistrées !");
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView()
        ]);
    }

    #[Route('/admin/user/{id}/delete', name: 'admin_user_delete')]
    public function delete(User $user, EntityManagerInterface $manager): Response
    {
        if (count($user->getBookings()) > 0) {
            $this->addFlash('warning', "Vous ne pouvez pas supprimer l'utilisateur <strong>{$user->getFirstName()}</strong> car il possède des réservations.");
        } else {
            $manager->remove($user);
            $manager->flush();

            $this->addFlash('success', "L'utilisateur <strong>{$user->getFirstName()}</strong> a bien été supprimé.");
        }

        return $this->redirectToRoute('admin_users_index');
    }
}
