<?php

namespace App\Controller;

use App\Entity\PaymentDetails;
use App\Form\PaymentDetailsType;
use App\Service\PaymentDetailsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUSTOMER')]
class PaymentDetailsController extends AbstractController
{
    #[Route('/payment/details', name: 'app_payment_details')]
    public function index(Request $request, PaymentDetailsService $paymentDetailsService): Response
    {
        $customer = $this->getUser()->getCustomer();
        $paymentDetails = $customer->getPaymentDetails()->first();

        if (!$paymentDetails) {
            $paymentDetails = new PaymentDetails();
        }

        $form = $this->createForm(PaymentDetailsType::class, $paymentDetails);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $paymentDetailsService->saveForCustomer($paymentDetails, $customer);
            $this->addFlash('success', 'Los detalles de pago se han guardado correctamente.');

            return $this->redirectToRoute('app_payment_details');
        }

        return $this->render('payment_details/index.html.twig', [
            'paymentDetails' => $customer->getPaymentDetails(),
            'form' => $form->createView(),
        ]);
    }
}
