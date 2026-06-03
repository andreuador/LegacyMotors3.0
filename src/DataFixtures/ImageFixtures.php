<?php

namespace App\DataFixtures;

use App\Entity\Image;
use App\Entity\Vehicle;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ImageFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        $vehicles = $manager->getRepository(Vehicle::class)->findAll();

        foreach ($vehicles as $vehicle) {
            if (!$vehicle->getBrand() || !$vehicle->getModel()) {
                continue;
            }

            $image = new Image();
            $image->setFileName(sprintf(
                '%s_%s.jpg',
                $vehicle->getBrand()->getName(),
                $vehicle->getModel()->getName(),
            ));
            $image->setVehicle($vehicle);
            $manager->persist($image);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            VehicleFixtures::class,
        ];
    }

    public static function getGroups(): array
    {
        return ['catalogue'];
    }
}
