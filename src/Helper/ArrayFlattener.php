<?php

declare(strict_types=1);

namespace Fiedsch\Pathdumper\Helper;

use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

class ArrayFlattener
{
    /**
     * @param array $data
     * @param array $result
     * @param string $leadingKey
     * @return void
     */
    public static function getReducedArray(array $data, array &$result, string $leadingKey = ''): void
    {
        foreach (array_keys($data) as $k) {
            $newKey = '' === $leadingKey ? (string)$k : "$leadingKey.$k";
            if (is_scalar($data[$k]) || null === $data[$k]) {
                $result[$newKey] = $data[$k];
            } else {
                // handle objects by converting them to arrays first
                if (is_object($data[$k])) {
                    $data[$k] = self::objectToArray($data[$k]);
                }
                if (is_array($data[$k])) {
                    if (empty($data[$k])) {
                        $result[$newKey] = [];
                    } else {
                        self::getReducedArray($data[$k], $result, $newKey);
                    }
                } else {
                    $result[$newKey] = sprintf('%s', get_class($data[$k]));
                }
            }
        }
    }

    /**
     * Handle objects by converting their public data and methods to an array structure
     * Use Symfony's ObjectNormalizer so we obtain, what can be used in Twig (public variables, getters, hasers, isers)
     * See also https://twig.symfony.com/doc/3.x/templates.html#dot_operator
     */
    protected static function objectToArray(object $object): array
    {
        $serializer = new Serializer([new ObjectNormalizer()]);
        $asArray = $serializer->normalize($object);

        $result = [];
        self::getReducedArray($asArray, $result);

        return $result;
    }
}
