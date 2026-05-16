<?php

namespace App\DataFixtures;

use App\Entity\Ad;
use Faker\Factory;
use App\Entity\Role;
use App\Entity\User;
use App\Entity\Image;
use App\Entity\Booking;
use App\Entity\Comment;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // Rôle admin
        $adminRole = new Role();
        $adminRole->setTitle('ROLE_ADMIN');
        $manager->persist($adminRole);

        // Utilisateur admin
        $adminUser = new User();
        $adminUser->setFirstName('Badr')
                  ->setLastName('Bechtioui')
                  ->setEmail('badr.bechtioui@gmail.com')
                  ->setHash($this->hasher->hashPassword($adminUser, 'password'))
                  ->setPicture('https://randomuser.me/api/portraits/men/94.jpg')
                  ->setIntroduction($faker->sentence())
                  ->setDescription('<p>' . implode('</p><p>', $faker->paragraphs(3)) . '</p>')
                  ->addUserRole($adminRole);
        $manager->persist($adminUser);

        // Utilisateurs normaux
        $users  = [];
        $genres = ['male', 'female'];

        for ($i = 1; $i <= 10; $i++) {
            $user  = new User();
            $genre = $faker->randomElement($genres);

            $pictureId = $faker->numberBetween(1, 99);
            $picture   = 'https://randomuser.me/api/portraits/'
                       . ($genre === 'male' ? 'men/' : 'women/')
                       . $pictureId . '.jpg';

            $user->setFirstName($faker->firstName($genre))
                 ->setLastName($faker->lastName())
                 ->setEmail($faker->email())
                 ->setIntroduction($faker->sentence())
                 ->setDescription('<p>' . implode('</p><p>', $faker->paragraphs(3)) . '</p>')
                 ->setHash($this->hasher->hashPassword($user, 'password'))
                 ->setPicture($picture);

            $manager->persist($user);
            $users[] = $user;
        }

        // Annonces
        for ($i = 1; $i <= 30; $i++) {
            $ad           = new Ad();
            $coverImage   = "https://picsum.photos/1000/350?random=$i";
            $introduction = $faker->paragraph(2);
            $content      = '<p>' . implode('</p><p>', $faker->paragraphs(5)) . '</p>';
            $author       = $users[array_rand($users)];

            $ad->setTitle($faker->sentence())
               ->setCoverImage($coverImage)
               ->setIntroduction($introduction)
               ->setContent($content)
               ->setPrice(mt_rand(40, 200))
               ->setRooms(mt_rand(1, 5))
               ->setAuthor($author);

            // Images de l'annonce
            for ($j = 1; $j <= mt_rand(2, 5); $j++) {
                $image = new Image();
                $image->setUrl("https://picsum.photos/800/600?random=" . ($i * 10 + $j))
                      ->setCaption($faker->sentence())
                      ->setAd($ad);
                $manager->persist($image);
            }

            // Réservations
            for ($j = 1; $j <= mt_rand(2, 10); $j++) {
                $booking   = new Booking();
                $createdAt = $faker->dateTimeBetween('-6 months');
                $startDate = $faker->dateTimeBetween('-3 months');
                $duration  = mt_rand(3, 10);
                $endDate   = (clone $startDate)->modify("+$duration days");
                $booker    = $users[array_rand($users)];

                $booking->setBooker($booker)
                        ->setAd($ad)
                        ->setStartDate($startDate)
                        ->setEndDate($endDate)
                        ->setCreatedAt($createdAt)
                        ->setAmount($ad->getPrice() * $duration)
                        ->setComment($faker->paragraph());

                $manager->persist($booking);

                // Commentaire aléatoire
                if (mt_rand(0, 1)) {
                    $comment = new Comment();
                    $comment->setContent($faker->paragraph())
                            ->setRating(mt_rand(1, 5))
                            ->setAuthor($booker)
                            ->setAd($ad);
                    $manager->persist($comment);
                }
            }

            $manager->persist($ad);
        }

        $manager->flush();
    }
}
