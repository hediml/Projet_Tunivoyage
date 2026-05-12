<?php

namespace App\Form\Validation;

use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AttributeValidator
{
    private static ?ValidatorInterface $validator = null;

    public static function firstError(object $payload): ?string
    {
        $violations = self::validator()->validate($payload);

        return \count($violations) > 0 ? (string) $violations[0]->getMessage() : null;
    }

    private static function validator(): ValidatorInterface
    {
        if (!self::$validator instanceof ValidatorInterface) {
            self::$validator = Validation::createValidatorBuilder()
                ->enableAttributeMapping()
                ->getValidator();
        }

        return self::$validator;
    }
}
