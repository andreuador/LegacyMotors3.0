<?php

namespace App\Controller;

use App\Entity\PaymentDetails;
use App\Form\PaymentDetailsType;
use App\Repository\InvoiceRepository;
use App\Repository\VehicleRepository;
use App\Enum\ReservationStatus;
use App\Service\CheckoutService;
use App\Service\PaymentDetailsService;
use App\Service\ReservationCartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUSTOMER')]
class GarageController extends AbstractController
{
    #[Route('/garages', name: 'app_garage')]
    public function index(
        InvoiceRepository $invoiceRepository,
        ReservationCartService $reservationCartService,
        Request $request,
        PaymentDetailsService $paymentDetailsService,
    ): Response {
        $login = $this->getUser();
        $customer = $login->getCustomer();
        $pendingReservation = $reservationCartService->getPendingReservation($customer);
        $vehicles = $pendingReservation ? $pendingReservation->getVehicles() : [];
        $closedReservations = $customer->getReservations()->filter(static fn ($reservation) => $reservation->getStatus() === ReservationStatus::COMPLETED);
        $userInvoices = $invoiceRepository->findBy(['customer' => $customer]);
        $selectedDate = $pendingReservation?->getStartDate()?->format('Y-m-d');

        $paymentDetails = $customer->getPaymentDetails()->first();
        if (!$paymentDetails) {
            $paymentDetails = new PaymentDetails();
        }

        $paymentDetailsForm = $this->createForm(PaymentDetailsType::class, $paymentDetails);
        $paymentDetailsForm->handleRequest($request);

        if ($paymentDetailsForm->isSubmitted() && $paymentDetailsForm->isValid()) {
            $paymentDetails = $paymentDetailsForm->getData();

            if (!$paymentDetails->getPaymentMethod() || !$paymentDetails->getCardNumber()) {
                $this->addFlash('warning', 'Debes anadir la tarjeta para completar la reserva.');
            } else {
                $paymentDetailsService->saveForCustomer($paymentDetails, $customer);
                $this->addFlash('success', 'Los detalles de pago se han guardado correctamente.');
            }

            return $this->redirectToRoute('app_garage');
        }

        return $this->render('garage/index.html.twig', [
            'vehicles' => $vehicles,
            'pendingReservation' => $pendingReservation,
            'invoices' => $userInvoices,
            'reservations' => $closedReservations,
            'selectedDate' => $selectedDate,
            'form' => $paymentDetailsForm->createView(),
        ]);
    }

    #[Route('/add-to-cart', name: 'app_garage_add_to_cart', methods: ['POST'])]
    public function addToCart(Request $request, VehicleRepository $vehicleRepository, ReservationCartService $reservationCartService): Response
    {
        $vehicleId = $request->request->get('vehicle_id');
        $vehicle = $vehicleRepository->find($vehicleId);

        if (!$vehicle) {
            return $this->redirectToRoute('app_garage');
        }

        try {
            $reservationCartService->addVehicle($this->getUser()->getCustomer(), $vehicle);
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $this->addFlash('warning', $exception->getMessage());
        }

        return $this->redirectToRoute('app_details_vehicle', ['id' => $vehicleId]);
    }

    #[Route('/delete/{id}', name: 'app_garage_delete_vehicle', methods: ['POST'])]
    public function remove(int $id, Request $request, VehicleRepository $vehicleRepository, ReservationCartService $reservationCartService): Response
    {
        if (!$this->isCsrfTokenValid('garage_delete'.$id, $request->getPayload()->get('_token'))) {
            return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
        }

        $customer = $this->getUser()->getCustomer();
        $vehicle = $vehicleRepository->find($id);
        $pendingReservation = $reservationCartService->getPendingReservation($customer);

        if (!$vehicle || !$pendingReservation) {
            $this->addFlash('warning', 'No se ha encontrado el coche en tu garaje.');
            return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
        }

        $reservationCartService->removeVehicle($pendingReservation, $vehicle);
        $this->addFlash('danger', 'Has eliminado el coche del garaje.');

        return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/checkout', name: 'app_garage_checkout', methods: ['POST'])]
    public function checkout(Request $request, ReservationCartService $reservationCartService, CheckoutService $checkoutService): Response
    {
        if (!$this->isCsrfTokenValid('garage_checkout', $request->getPayload()->get('_token'))) {
            return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
        }

        $customer = $this->getUser()->getCustomer();
        $pendingReservation = $reservationCartService->getPendingReservation($customer);

        if (!$pendingReservation) {
            $this->addFlash('danger', 'No hay una reserva pendiente para completar.');
            return $this->redirectToRoute('app_garage');
        }

        try {
            $invoice = $checkoutService->checkout($customer, $pendingReservation);
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $this->addFlash('warning', $exception->getMessage());
            return $this->redirectToRoute('app_garage');
        }

        if (!$invoice) {
            $this->addFlash('warning', 'Debes anadir algun metodo de pago.');
            return $this->redirectToRoute('app_garage');
        }

        $this->addFlash('success', 'Reserva realizada con exito.');

        return $this->redirectToRoute('app_garage');
    }
}
