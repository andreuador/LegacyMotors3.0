<?php

namespace App\Controller;

use App\Entity\Customer;
use App\Form\CustomerType;
use App\Service\LoginPasswordService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegisterController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, EntityManagerInterface $entityManager, LoginPasswordService $loginPasswordService): Response
    {
        $customer = new Customer();
        $form = $this->createForm(CustomerType::class, $customer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $login = $customer->getLogin();
            $loginPasswordService->hashPlainPassword($login);
            $login->setRole('ROLE_CUSTOMER');
            $customer->setDeleted(false);

            $entityManager->persist($customer);
            $entityManager->persist($login);
            $entityManager->flush();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('register/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
