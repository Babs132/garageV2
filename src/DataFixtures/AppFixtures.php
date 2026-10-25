<?php

namespace App\DataFixtures;

use App\Entity\Ad;
use App\Entity\User;
use App\Entity\Image;
use App\Entity\Brand;
use Faker\Factory;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private $hasher;
    private $slugger;

    public function __construct(UserPasswordHasherInterface $hasher, SluggerInterface $slugger)
    {
        $this->hasher = $hasher;
        $this->slugger = $slugger;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // Récupération STRICTE depuis les variables d'environnement (.env / .env.local)
        // Aucune valeur par défaut en dur pour garantir une sécurité maximale
        $adminEmail = $_ENV['ADMIN_EMAIL'] ?? throw new \InvalidArgumentException('La variable d\'environnement ADMIN_EMAIL est manquante.');
        $adminPassword = $_ENV['ADMIN_PASSWORD'] ?? throw new \InvalidArgumentException('La variable d\'environnement ADMIN_PASSWORD est manquante.');

        // 1. Création de l'Admin
        $admin = new User();
        $admin->setFirstName('Babs')
            ->setLastName('Sane')
            ->setEmail($adminEmail)
            ->setSlug(strtolower($this->slugger->slug('Babs Sane')))
            ->setIntroduction($faker->sentence())
            ->setDescription('<p>' . join('</p><p>', $faker->paragraphs(3)) . '</p>')
            ->setRoles(['ROLE_ADMIN'])
            ->setPicture('https://randomuser.me/api/portraits/men/1.jpg')
            ->setPassword($this->hasher->hashPassword($admin, $adminPassword));

        $manager->persist($admin);

        // 2. Création des Marques (Brand)
        $brandNames = ['Audi', 'BMW', 'Mercedes', 'Peugeot', 'Renault', 'Volkswagen', 'Tesla'];
        $brandsObjects = [];

        foreach ($brandNames as $name) {
            $brand = new Brand();
            $brand->setNom($name);
            $manager->persist($brand);
            $brandsObjects[] = $brand;
        }

        // 3. Création des Voitures (Ad)
        $fuels = ['Essence', 'Diesel', 'Hybride', 'Électrique'];
        $transmissions = ['Manuelle', 'Automatique'];

        for ($i = 1; $i <= 10; $i++) {
            $ad = new Ad();
            /** @var Brand $brandObj */
            $brandObj = $faker->randomElement($brandsObjects);
            $model = $faker->word();
            $title = $brandObj->getNom() . ' ' . $model;

            $ad->setBrand($brandObj)
                ->setModel($model)
                ->setTitle($title)
                ->setSlug(strtolower($this->slugger->slug($title)))
                ->setPrice(mt_rand(8000, 60000))
                ->setKilometers(mt_rand(5000, 180000))
                ->setCoverImage("https://images.unsplash.com/photo-1555215695-3004980ad54e?auto=format&fit=crop&w=900&q=80")
                ->setDescription($faker->paragraph(5))
                ->setOwners(mt_rand(1, 3))
                ->setDisplacement(mt_rand(12, 30) / 10 . " L")
                ->setPower(mt_rand(90, 450))
                ->setFuel($faker->randomElement($fuels))
                ->setYear(mt_rand(2015, 2024))
                ->setTransmission($faker->randomElement($transmissions))
                ->setOptions("Climatisation, GPS, Bluetooth")
                ->setAuthor($admin);

            $manager->persist($ad);

            for ($j = 1; $j <= 3; $j++) {
                $image = new Image();
                $image->setUrl("https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&w=900&q=80")
                    ->setCaption($faker->sentence())
                    ->setAd($ad);
                $manager->persist($image);
            }
        }

        $manager->flush();
    }
}