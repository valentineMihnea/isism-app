<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

class StockAdjustmentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // We use unmapped fields because we want to calculate the math manually, 
            // rather than overriding the product's total directly from the form.
            ->add('adjustmentAmount', IntegerType::class, [
                'mapped' => false,
                'label' => 'Adjustment Amount (e.g., 5 to add, -3 to remove)',
                'constraints' => [
                    new NotBlank(['message' => 'Please enter an adjustment amount.']),
                ],
            ])
            ->add('reason', TextType::class, [
                'mapped' => false,
                'label' => 'Reason for Adjustment',
                'constraints' => [
                    new NotBlank(['message' => 'Please provide a reason for the audit log.']),
                ],
            ]);
    }
}