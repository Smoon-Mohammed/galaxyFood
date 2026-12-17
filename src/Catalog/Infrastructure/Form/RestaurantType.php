<?php

namespace App\Catalog\Infrastructure\Form;

use App\Catalog\Application\RestaurantData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Création d'un restaurant par le responsable des opérations (annexe E). */
final class RestaurantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('address', TextType::class, ['label' => 'Adresse'])
            ->add('cuisineType', TextType::class, ['label' => 'Type de cuisine', 'attr' => ['placeholder' => 'Japonais, pizzeria, bistrot…']])
            ->add('minimumOrderAmount', MoneyType::class, [
                'label' => 'Minimum de commande',
                'currency' => 'EUR',
                'divisor' => 100,
                'input' => 'integer',
                'invalid_message' => 'Saisissez un montant valide, par exemple 12,50.',
                'help' => 'Calculé sur le seul prix des produits commandés.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => RestaurantData::class]);
    }
}
