<?php

namespace App\Catalog\Infrastructure\Form;

use App\Catalog\Application\ProductData;
use App\Catalog\Domain\MenuSection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Un produit : un nom, une petite description, un prix et sa rubrique (annexe B). */
final class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('description', TextType::class, ['label' => 'Petite description', 'required' => false])
            ->add('price', MoneyType::class, [
                'label' => 'Prix TTC',
                'currency' => 'EUR',
                'divisor' => 100,
                'input' => 'integer',
                'invalid_message' => 'Saisissez un montant valide, par exemple 12,50.',
                'help' => 'Un nouveau prix ne change pas les commandes déjà passées.',
            ])
            ->add('section', EnumType::class, [
                'label' => 'Rubrique',
                'class' => MenuSection::class,
                'choice_label' => fn (MenuSection $s) => $s->label(),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ProductData::class]);
    }
}
