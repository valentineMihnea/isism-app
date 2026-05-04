<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class UserCreationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'constraints' => [
                    new NotBlank(['message' => 'Username cannot be empty.']),
                    new Length([
                        'min' => 4,
                        'minMessage' => 'Username must be at least {{ limit }} characters long.',
                    ]),
                ],
            ])
            ->add('password', PasswordType::class, [
                // REQ-3: Censored password field
                'attr' => ['id' => 'password-field'], // ID for our reveal button
                'constraints' => [
                    new NotBlank(['message' => 'Password cannot be empty.']),
                    new Length([
                        'min' => 8,
                        'minMessage' => 'Password must be at least {{ limit }} characters long.',
                    ]),
                    new Regex([
                        // REQ-7: Must contain at least one of these special characters
                        'pattern' => '/[!@#\$%\^&\*]/',
                        'message' => 'Password must contain at least one special character (!, @, #, $, %, ^, &, *).',
                    ]),
                ],
            ])
            ->add('role', ChoiceType::class, [
                'choices'  => [
                    'Warehouse Staff' => 'staff',
                    'Manager' => 'manager',
                    'Supplier' => 'supplier',
                ],
                'placeholder' => 'Select a role',
                'constraints' => [
                    new NotBlank(['message' => 'Please select a role.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
