<?php

namespace App\Controller;

use App\Entity\Vehicle;
use App\Service\ReservationCartService;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('PUBLIC_ACCESS')]
#[Route('/details/vehicle')]
class DetailsVehicleController extends AbstractController
{
    #[Route('/{id}/show', name: 'app_details_vehicle')]
    public function index(Vehicle $vehicle, ReservationService $reservationService): Response
    {
        $reservations = $vehicle->getReservations();
        $currentDate = new \DateTime();

        $availableDates = [];
        for ($i = 1; $i <= 30; $i++) {
            $availableDate = (clone $currentDate)->modify("+$i day");

            if ($reservationService->isVehicleAvailable($vehicle, $availableDate, $availableDate)) {
                $availableDates[] = $availableDate;
            }
        }

        return $this->render('details_vehicle/index.html.twig', [
            'vehicle' => $vehicle,
            'reservations' => $reservations,
            'availableDates' => $availableDates,
        ]);
    }

    #[Route('/{id}/add-to-cart', name: 'app_details_vehicle_add_to_cart', methods: ['POST'])]
    public function addToCart(Vehicle $vehicle, Request $request, ReservationCartService $reservationCartService): Response
    {
        if (!$this->isCsrfTokenValid('details_add_to_cart'.$vehicle->getId(), $request->getPayload()->get('_token'))) {
            return $this->redirectToRoute('app_details_vehicle', ['id' => $vehicle->getId()]);
        }

        $login = $this->getUser();

        if (!$login) {
            $this->addFlash(
                'warning',
                "Debes iniciar sesiÃ³n o registrarte para poder hacer una reserva."
            );
            return $this->redirectToRoute('app_login');
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('warning', 'Los administradores no pueden realizar reservas.');
            return $this->redirectToRoute('app_details_vehicle', ['id' => $vehicle->getId()]);
        }

        $selectedDate = $request->request->get('date');

        if (!$selectedDate) {
            $this->addFlash('warning', 'No se ha seleccionado ninguna fecha.');
            return $this->redirectToRoute('app_details_vehicle', ['id' => $vehicle->getId()]);
        }

        $customer = $login->getCustomer();
        $existingReservation = $reservationCartService->getPendingReservation($customer);

        if ($existingReservation) {
            $this->addFlash('danger', 'Ya tienes una reserva pendiente.');
            return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
        }

        try {
            $reservationDate = new \DateTime($selectedDate);
            $reservationCartService->createPendingReservation($customer, $vehicle, $reservationDate);
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $this->addFlash('warning', $exception->getMessage());
            return $this->redirectToRoute('app_details_vehicle', ['id' => $vehicle->getId()]);
        } catch (\Throwable) {
            $this->addFlash('warning', 'La fecha seleccionada no es valida.');
            return $this->redirectToRoute('app_details_vehicle', ['id' => $vehicle->getId()]);
        }
        $this->addFlash('success', "Se ha creado la reserva correctamente.");

        return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
    }
}
