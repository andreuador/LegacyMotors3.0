<?php

namespace App\Controller;

use App\Repository\VehicleRepository;
use App\Service\ReservationCartService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('PUBLIC_ACCESS')]
class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'app_catalogue_index')]
    public function index(VehicleRepository $vehicleRepository, PaginatorInterface $paginator, Request $request): Response
    {
        $q = $request->query->get('q', '');
        $query = empty($q) ? $vehicleRepository->findAllQuery() : $vehicleRepository->findByTextQuery($q);

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('catalogue/index.html.twig', [
            'vehicles' => $pagination,
            'pagination' => $pagination,
            'q' => $q,
        ]);
    }

    #[Route('/add/{id}', name: 'app_catalogue_add_vehicle', methods: ['POST'])]
    public function new(
        int $id,
        Request $request,
        VehicleRepository $vehicleRepository,
        ReservationCartService $reservationCartService,
    ): Response {
        if (!$this->isCsrfTokenValid('catalogue_add'.$id, $request->getPayload()->get('_token'))) {
            return $this->redirectToRoute('app_details_vehicle', ['id' => $id]);
        }

        $login = $this->getUser();

        if (!$login) {
            $this->addFlash('warning', 'Debes iniciar sesion o registrarte para poder hacer una reserva.');
            return $this->redirectToRoute('app_login');
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('warning', 'Los administradores no pueden realizar reservas.');
            return $this->redirectToRoute('app_details_vehicle', ['id' => $id]);
        }

        $customer = $login->getCustomer();
        $vehicle = $vehicleRepository->find($id);

        if (!$vehicle) {
            $this->addFlash('warning', 'No se ha encontrado el vehiculo.');
            return $this->redirectToRoute('app_catalogue_index');
        }

        if (!$reservationCartService->getPendingReservation($customer)) {
            try {
                $reservationCartService->createPendingReservation($customer, $vehicle, new \DateTime());
            } catch (\DomainException|\InvalidArgumentException $exception) {
                $this->addFlash('warning', $exception->getMessage());
                return $this->redirectToRoute('app_details_vehicle', ['id' => $id]);
            }

            $this->addFlash('success', 'Se ha creado la reserva correctamente.');
        } else {
            $this->addFlash('danger', 'Ya tienes una reserva pendiente.');
        }

        return $this->redirectToRoute('app_garage', [], Response::HTTP_SEE_OTHER);
    }
}
