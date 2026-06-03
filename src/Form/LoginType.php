<?php

namespace App\Form;

use App\Entity\Login;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class LoginType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['password_required']) {
            $passwordConstraints = [
                new NotBlank(),
                new Length(['min' => 6, 'max' => 72]),
            ];
        } else {
            $passwordConstraints = [
                new Callback(function (?string $value, ExecutionContextInterface $context): void {
                    if ($value && (strlen($value) < 6 || strlen($value) > 72)) {
                        $context->buildViolation('La contrasena debe tener entre 6 y 72 caracteres.')
                            ->addViolation();
                    }
                }),
            ];
        }

        $builder
            ->add('username', TextType::class)
            ->add('plainPassword', PasswordType::class, [
                'required' => $options['password_required'],
                'constraints' => $passwordConstraints,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Login::class,
            'password_required' => true,
        ]);

        $resolver->setAllowedTypes('password_required', 'bool');
    }
}
