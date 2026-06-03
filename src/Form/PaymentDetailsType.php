<?php

namespace App\Form;

use App\Entity\PaymentDetails;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class PaymentDetailsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('payment_method', ChoiceType::class, [
                'choices' => [
                    'Visa' => 'Visa',
                    'Mastercard' => 'Mastercard',
                ],
                'label' => 'Metodo de pago',
            ])
            ->add('cardNumber', TextType::class, [
                'label' => 'Numero de tarjeta',
                'attr' => [
                    'autocomplete' => 'cc-number',
                    'maxlength' => 19,
                    'pattern' => '^[0-9 ]{12,19}$',
                ],
                'constraints' => [
                    new Length(['min' => 12, 'max' => 19]),
                    new Regex([
                        'pattern' => '/^[0-9 ]+$/',
                        'message' => 'Introduce solo numeros y espacios.',
                    ]),
                ],
            ])
            ->add('expiry_date', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Fecha de expiracion',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentDetails::class,
        ]);
    }
}
