<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Platforms\AbstractPlatform;

class DoctrineEnumTypeServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // Vérifie si le type 'enum' n'est pas déjà enregistré
        if (!Type::hasType('enum')) {
            Type::addType('enum', EnumType::class);
        }

        // Mappe 'enum' sur 'string' pour Doctrine
        $platform = $this->app['db']->getDoctrineConnection()->getDatabasePlatform();
        $platform->registerDoctrineTypeMapping('enum', 'string');
    }

    public function register()
    {
        //
    }
}

// Implémentation minimale du type enum
class EnumType extends Type
{
    public function getSQLDeclaration(array $fieldDeclaration, AbstractPlatform $platform)
    {
        return "ENUM('" . implode("','", $fieldDeclaration['allowed']) . "')";
    }

    public function getName()
    {
        return 'enum';
    }
}
