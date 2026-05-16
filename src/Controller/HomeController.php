<?php

namespace App\Controller;

use App\Repository\AdRepository;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class HomeController extends AbstractController
{
    #[Route('/', name: 'homepage')]
    public function index(AdRepository $adsRepo, UserRepository $userRepo): Response
    {
        return $this->render('home.html.twig', [
            'ads'   => $adsRepo->findBestAds(4),
            'users' => $userRepo->findBestUsers(2)
        ]);
    }
}
