<?php

namespace App\Identity\Infrastructure\Controller;

use App\Identity\Application\AccountData;
use App\Identity\Application\RegisterCustomer;
use App\Identity\Domain\EmailAlreadyUsed;
use App\Identity\Infrastructure\Form\AccountType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Le contrôleur traduit HTTP en appel du cas d'usage, puis le résultat en page. Aucune règle ici. */
final class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function register(Request $request, RegisterCustomer $registerCustomer, Security $security): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $data = new AccountData();
        $form = $this->createForm(AccountType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $customer = $registerCustomer($data);
                $security->login($customer, 'form_login', 'main');
                $this->addFlash('success', sprintf('Bienvenue %s, votre compte est créé.', $customer->getFirstName()));

                return $this->redirectToRoute('app_cart');
            } catch (EmailAlreadyUsed $e) {
                $form->get('email')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('security/register.html.twig', ['form' => $form]);
    }
}
