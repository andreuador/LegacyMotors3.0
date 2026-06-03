<?php

namespace App\Tests\Functional;

use App\Entity\Brand;
use App\Entity\Customer;
use App\Entity\Employee;
use App\Entity\Login;
use App\Entity\Model;
use App\Entity\Provider;
use App\Entity\Vehicle;
use App\Repository\LoginRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityAndCatalogueTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;

    public function testCatalogueShowsPersistedVehicles(): void
    {
        $client = $this->createAppClient();
        $this->requireDatabase();
        $vehicle = $this->createVehicle('Legacy Test Brand', 'Smoke Coupe');

        $client->request('GET', '/catalogue');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', $vehicle->getBrand()->getName());
        self::assertSelectorTextContains('body', $vehicle->getModel()->getName());
    }

    public function testAnonymousUsersAreRedirectedFromAdmin(): void
    {
        $client = $this->createAppClient();

        $client->request('GET', '/admin/vehicles');

        self::assertResponseRedirects('/login');
    }

    public function testCustomerCannotAccessAdminArea(): void
    {
        $client = $this->createAppClient();
        $this->requireDatabase();
        $client->loginUser($this->createCustomerLogin());

        $client->request('GET', '/admin/vehicles');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanAccessAdminArea(): void
    {
        $client = $this->createAppClient();
        $this->requireDatabase();
        $client->loginUser($this->createAdminLogin());

        $client->request('GET', '/admin/vehicles');

        self::assertResponseIsSuccessful();
    }

    public function testRegistrationCreatesCustomerWithHashedPasswordAndCustomerRole(): void
    {
        $client = $this->createAppClient();
        $this->requireDatabase();
        $username = 'customer_' . uniqid();
        $plainPassword = 'secret123';

        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Registrar')->form([
            'customer[name]' => 'Test',
            'customer[lastname]' => 'Customer',
            'customer[email]' => $username . '@example.com',
            'customer[phone]' => '600000000',
            'customer[address]' => 'Test street',
            'customer[dni]' => strtoupper(substr(md5($username), 0, 9)),
            'customer[login][username]' => $username,
            'customer[login][plainPassword]' => $plainPassword,
        ]);

        $client->submit($form);

        self::assertResponseRedirects('/login');

        $login = static::getContainer()->get(LoginRepository::class)->findOneBy(['username' => $username]);

        self::assertInstanceOf(Login::class, $login);
        self::assertSame('ROLE_CUSTOMER', $login->getRole());
        self::assertNotSame($plainPassword, $login->getPassword());
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($login, $plainPassword));
    }

    public function testLoginWithValidCredentialsRedirectsToHome(): void
    {
        $client = $this->createAppClient();
        $this->requireDatabase();
        $username = 'login_' . uniqid();
        $plainPassword = 'secret123';

        $this->createCustomerLogin($username, $plainPassword);
        $crawler = $client->request('GET', '/login');
        $csrfToken = $crawler->filter('input[name="_csrf_token"]')->attr('value');

        $client->request('POST', '/login', [
            '_username' => $username,
            '_password' => $plainPassword,
            '_csrf_token' => $csrfToken,
        ]);

        self::assertResponseRedirects('/');
    }

    private function createAppClient(): KernelBrowser
    {
        self::ensureKernelShutdown();

        $client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        return $client;
    }

    private function requireDatabase(): void
    {
        try {
            $this->entityManager->getConnection()->executeQuery('SELECT 1');
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database is not available: ' . $exception->getMessage());
        }
    }

    private function createCustomerLogin(?string $username = null, string $plainPassword = 'secret123'): Login
    {
        $username ??= 'customer_' . uniqid();

        $login = new Login();
        $login->setUsername($username);
        $login->setRole('ROLE_CUSTOMER');
        $login->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($login, $plainPassword));

        $customer = new Customer();
        $customer->setName('Test');
        $customer->setLastname('Customer');
        $customer->setEmail($username . '@example.com');
        $customer->setPhone('600000000');
        $customer->setAddress('Test street');
        $customer->setDni(strtoupper(substr(md5($username), 0, 9)));
        $customer->setDeleted(false);
        $customer->setLogin($login);

        $this->entityManager->persist($login);
        $this->entityManager->persist($customer);
        $this->entityManager->flush();

        return $login;
    }

    private function createAdminLogin(): Login
    {
        $username = 'admin_' . uniqid();

        $login = new Login();
        $login->setUsername($username);
        $login->setRole('ROLE_ADMIN');
        $login->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($login, 'admin123'));

        $employee = new Employee();
        $employee->setName('Test');
        $employee->setLastname('Admin');
        $employee->setEmail($username . '@example.com');
        $employee->setPhone('600000000');
        $employee->setSalary(1500);
        $employee->setHireDate(new \DateTime());
        $employee->setDeleted(false);
        $employee->setLogin($login);

        $this->entityManager->persist($login);
        $this->entityManager->persist($employee);
        $this->entityManager->flush();

        return $login;
    }

    private function createVehicle(string $brandName, string $modelName): Vehicle
    {
        $provider = new Provider();
        $provider->setName('Test provider ' . uniqid());
        $provider->setEmail('provider_' . uniqid() . '@example.com');
        $provider->setDni(strtoupper(substr(md5(uniqid()), 0, 9)));
        $provider->setCif(strtoupper(substr(md5(uniqid()), 0, 9)));
        $provider->setAddress('Provider street');
        $provider->setPhone('600000000');
        $provider->setDeleted(false);

        $brand = new Brand();
        $brand->setName($brandName);

        $model = new Model();
        $model->setName($modelName);
        $model->setYear(2024);
        $model->setBrand($brand);

        $vehicle = new Vehicle();
        $vehicle->setPlate(substr('9999' . strtoupper(substr(md5(uniqid()), 0, 3)), 0, 7));
        $vehicle->setFuel('Gasolina');
        $vehicle->setColor('Rojo');
        $vehicle->setPricePerDay(250);
        $vehicle->setEngine('V8');
        $vehicle->setPower('450');
        $vehicle->setConsumption('11.5');
        $vehicle->setAcceleration('4.2');
        $vehicle->setDescription('Vehicle created by functional test.');
        $vehicle->setDeleted(false);
        $vehicle->setTransmission('Manual');
        $vehicle->setProvider($provider);
        $vehicle->setBrand($brand);
        $vehicle->setModel($model);

        $this->entityManager->persist($provider);
        $this->entityManager->persist($brand);
        $this->entityManager->persist($model);
        $this->entityManager->persist($vehicle);
        $this->entityManager->flush();

        return $vehicle;
    }
}
