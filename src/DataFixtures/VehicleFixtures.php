<?php

namespace App\DataFixtures;

use App\Entity\Brand;
use App\Entity\Model;
use App\Entity\Vehicle;
use App\Repository\ProviderRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class VehicleFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    /**
     * The catalogue templates build image paths as:
     * public/images/vehicles/hola/{brand}_{model}.jpg
     */
    private const VEHICLES = [
        ['brand' => 'Aston Martin', 'model' => 'DB5', 'year' => 1964, 'fuel' => 'Gasolina', 'color' => 'Plateado', 'price' => 790, 'engine' => 'I6', 'power' => '282', 'consumption' => '12.8', 'acceleration' => '8.1', 'transmission' => 'Manual'],
        ['brand' => 'Audi', 'model' => 'R8', 'year' => 2019, 'fuel' => 'Gasolina', 'color' => 'Azul', 'price' => 680, 'engine' => 'V10', 'power' => '570', 'consumption' => '13.1', 'acceleration' => '3.4', 'transmission' => 'Automatico'],
        ['brand' => 'BMW', 'model' => 'M3 E30', 'year' => 1988, 'fuel' => 'Gasolina', 'color' => 'Rojo', 'price' => 430, 'engine' => 'I4', 'power' => '215', 'consumption' => '9.8', 'acceleration' => '6.7', 'transmission' => 'Manual'],
        ['brand' => 'Bugatti', 'model' => 'Chiron Sport', 'year' => 2020, 'fuel' => 'Gasolina', 'color' => 'Negro', 'price' => 1200, 'engine' => 'W16', 'power' => '1500', 'consumption' => '22.5', 'acceleration' => '2.4', 'transmission' => 'Automatico'],
        ['brand' => 'Chevrolet', 'model' => 'Corvette C6 ZR1', 'year' => 2012, 'fuel' => 'Gasolina', 'color' => 'Amarillo', 'price' => 520, 'engine' => 'V8', 'power' => '638', 'consumption' => '14.7', 'acceleration' => '3.5', 'transmission' => 'Manual'],
        ['brand' => 'Ferrari', 'model' => 'F40', 'year' => 1991, 'fuel' => 'Gasolina', 'color' => 'Rojo', 'price' => 1100, 'engine' => 'V8', 'power' => '478', 'consumption' => '15.0', 'acceleration' => '4.1', 'transmission' => 'Manual'],
        ['brand' => 'Ford', 'model' => 'Mustang', 'year' => 1967, 'fuel' => 'Gasolina', 'color' => 'Verde', 'price' => 390, 'engine' => 'V8', 'power' => '320', 'consumption' => '13.5', 'acceleration' => '6.5', 'transmission' => 'Manual'],
        ['brand' => 'Honda', 'model' => 'NSX', 'year' => 1992, 'fuel' => 'Gasolina', 'color' => 'Blanco', 'price' => 510, 'engine' => 'V6', 'power' => '270', 'consumption' => '10.2', 'acceleration' => '5.9', 'transmission' => 'Manual'],
        ['brand' => 'Jaguar', 'model' => 'E-Type', 'year' => 1969, 'fuel' => 'Gasolina', 'color' => 'Granate', 'price' => 480, 'engine' => 'I6', 'power' => '265', 'consumption' => '11.7', 'acceleration' => '7.0', 'transmission' => 'Manual'],
        ['brand' => 'Lamborghini', 'model' => 'Aventador', 'year' => 2018, 'fuel' => 'Gasolina', 'color' => 'Naranja', 'price' => 980, 'engine' => 'V12', 'power' => '740', 'consumption' => '17.2', 'acceleration' => '2.9', 'transmission' => 'Automatico'],
        ['brand' => 'Land Rover', 'model' => 'Range Rover Velar', 'year' => 2021, 'fuel' => 'Gasoil', 'color' => 'Gris', 'price' => 360, 'engine' => 'I6', 'power' => '300', 'consumption' => '7.6', 'acceleration' => '6.5', 'transmission' => 'Automatico'],
        ['brand' => 'Mazda', 'model' => 'RX-7', 'year' => 1995, 'fuel' => 'Gasolina', 'color' => 'Azul', 'price' => 420, 'engine' => 'Rotary', 'power' => '255', 'consumption' => '12.0', 'acceleration' => '5.3', 'transmission' => 'Manual'],
        ['brand' => 'McLaren', 'model' => 'P1', 'year' => 2015, 'fuel' => 'Gasolina', 'color' => 'Amarillo', 'price' => 1150, 'engine' => 'V8 Hybrid', 'power' => '916', 'consumption' => '8.3', 'acceleration' => '2.8', 'transmission' => 'Automatico'],
        ['brand' => 'Mercedes-Benz', 'model' => '300SL', 'year' => 1955, 'fuel' => 'Gasolina', 'color' => 'Plateado', 'price' => 990, 'engine' => 'I6', 'power' => '215', 'consumption' => '11.0', 'acceleration' => '8.8', 'transmission' => 'Manual'],
        ['brand' => 'Nissan', 'model' => 'Skyline GT-R (R34)', 'year' => 1999, 'fuel' => 'Gasolina', 'color' => 'Azul', 'price' => 540, 'engine' => 'I6', 'power' => '280', 'consumption' => '11.8', 'acceleration' => '4.9', 'transmission' => 'Manual'],
        ['brand' => 'Porsche', 'model' => '911 GT3 RS', 'year' => 2022, 'fuel' => 'Gasolina', 'color' => 'Blanco', 'price' => 760, 'engine' => 'Flat-6', 'power' => '525', 'consumption' => '13.4', 'acceleration' => '3.2', 'transmission' => 'Automatico'],
        ['brand' => 'Rolls-Royce', 'model' => 'Phantom III', 'year' => 1937, 'fuel' => 'Gasolina', 'color' => 'Negro', 'price' => 870, 'engine' => 'V12', 'power' => '165', 'consumption' => '20.0', 'acceleration' => '12.0', 'transmission' => 'Manual'],
        ['brand' => 'Subaru', 'model' => 'WRX STI (Impreza)', 'year' => 2004, 'fuel' => 'Gasolina', 'color' => 'Azul', 'price' => 350, 'engine' => 'Flat-4', 'power' => '280', 'consumption' => '10.9', 'acceleration' => '5.4', 'transmission' => 'Manual'],
        ['brand' => 'Tesla', 'model' => 'Roadster', 'year' => 2020, 'fuel' => 'Electrico', 'color' => 'Rojo', 'price' => 690, 'engine' => 'Electric', 'power' => '1000', 'consumption' => '0.0', 'acceleration' => '2.1', 'transmission' => 'Automatico'],
        ['brand' => 'Toyota', 'model' => 'Supra', 'year' => 1998, 'fuel' => 'Gasolina', 'color' => 'Naranja', 'price' => 470, 'engine' => 'I6', 'power' => '326', 'consumption' => '11.2', 'acceleration' => '4.9', 'transmission' => 'Manual'],
    ];

    public function __construct(private readonly ProviderRepository $providerRepository)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $providers = $this->providerRepository->findAll();

        if (!$providers) {
            throw new \RuntimeException('Provider fixtures must be loaded before vehicle fixtures.');
        }

        $brands = [];

        foreach (self::VEHICLES as $index => $data) {
            $brandName = $data['brand'];

            if (!isset($brands[$brandName])) {
                $brand = new Brand();
                $brand->setName($brandName);
                $manager->persist($brand);
                $brands[$brandName] = $brand;
            }

            $model = new Model();
            $model->setName($data['model']);
            $model->setYear($data['year']);
            $model->setBrand($brands[$brandName]);
            $manager->persist($model);

            $vehicle = new Vehicle();
            $vehicle->setPlate(sprintf('%04dLM%s', 1000 + $index, chr(65 + ($index % 26))));
            $vehicle->setFuel($data['fuel']);
            $vehicle->setColor($data['color']);
            $vehicle->setPricePerDay($data['price']);
            $vehicle->setTransmission($data['transmission']);
            $vehicle->setDeleted(false);
            $vehicle->setConsumption($data['consumption']);
            $vehicle->setAcceleration($data['acceleration']);
            $vehicle->setPower($data['power']);
            $vehicle->setEngine($data['engine']);
            $vehicle->setBrand($brands[$brandName]);
            $vehicle->setModel($model);
            $vehicle->setProvider($providers[$index % count($providers)]);
            $vehicle->setDescription($this->buildDescription($data));

            $manager->persist($vehicle);
            $this->addReference('vehicle_' . $index, $vehicle);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [ProviderFixtures::class];
    }

    public static function getGroups(): array
    {
        return ['catalogue'];
    }

    private function buildDescription(array $data): string
    {
        return sprintf(
            '%s %s de %d con motor %s, %s CV, transmision %s y color %s. Una unidad seleccionada para el catalogo local de Legacy Motors.',
            $data['brand'],
            $data['model'],
            $data['year'],
            $data['engine'],
            $data['power'],
            $data['transmission'],
            $data['color'],
        );
    }
}
