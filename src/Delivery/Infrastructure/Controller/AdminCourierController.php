<?php

namespace App\Delivery\Infrastructure\Controller;

use App\Delivery\Application\CreateCourierAccount;
use App\Delivery\Domain\CourierRepository;
use App\Identity\Application\AccountData;
use App\Identity\Infrastructure\Form\AccountType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Les opérations recrutent les livreurs et voient qui est disponible. */
#[Route('/admin/livreurs')]
final class AdminCourierController extends AbstractController
{
    #[Route('', name: 'admin_couriers', methods: ['GET', 'POST'])]
    public function index(Request $request, CourierRepository $couriers, CreateCourierAccount $createAccount): Response
    {
        $data = new AccountData();
        $form = $this->createForm(AccountType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $courier = $createAccount($data);
                $this->addFlash('success', sprintf('Compte créé pour %s. Envoyez-lui ses accès (%s).', $courier->getFullName(), $courier->getAccount()->getEmail()));

                return $this->redirectToRoute('admin_couriers');
            } catch (\DomainException $e) {
                $form->get('email')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('admin/couriers.html.twig', ['couriers' => $couriers->all(), 'form' => $form]);
    }
}
