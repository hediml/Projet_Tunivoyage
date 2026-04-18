<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    protected function configureContainer(ContainerConfigurator $container, LoaderInterface $loader, ContainerBuilder $builder): void
    {
        $configDir = $this->getProjectDir().'/config';
        $envPackagesDir = $configDir.'/packages/'.$this->environment;

        // Import config files from subdirectories directly to avoid resolving the project root as a file on Windows.
        $container->import($configDir.'/packages/*.{php,yaml}');
        if (is_dir($envPackagesDir)) {
            $container->import($envPackagesDir.'/*.{php,yaml}');
        }

        if (is_file($configDir.'/services.yaml')) {
            $container->import($configDir.'/services.yaml');
            if (is_file($configDir.'/services_'.$this->environment.'.yaml')) {
                $container->import($configDir.'/services_'.$this->environment.'.yaml');
            }

            return;
        }

        $container->import($configDir.'/services.php');
        if (is_file($configDir.'/services_'.$this->environment.'.php')) {
            $container->import($configDir.'/services_'.$this->environment.'.php');
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $configDir = $this->getProjectDir().'/config';
        $envRoutesDir = $configDir.'/routes/'.$this->environment;

        if (is_dir($envRoutesDir)) {
            $routes->import($envRoutesDir.'/*.{php,yaml}');
        }
        $routes->import($configDir.'/routes/*.{php,yaml}');

        if (is_file($configDir.'/routes.yaml')) {
            $routes->import($configDir.'/routes.yaml');
        } else {
            $routes->import($configDir.'/routes.php');
        }

        if ($fileName = (new \ReflectionObject($this))->getFileName()) {
            $routes->import($fileName, 'attribute');
        }
    }
}
