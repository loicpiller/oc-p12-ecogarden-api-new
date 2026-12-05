<?php

namespace App\DataFixtures;

use App\Entity\Advice;
use App\Entity\City;
use App\Entity\User;
use App\Enum\Month;
use App\Enum\Role;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public const PASSWORD = 'password';

    // City names have no accents: the specifications leave accents out of v1.
    private const CITIES = ['Paris', 'Lyon', 'Marseille', 'Toulouse', 'Bordeaux', 'Lille', 'Nantes', 'Strasbourg'];

    /**
     * Login => [role, city]. Strasbourg has no user, Lyon has two.
     */
    private const USERS = [
        'admin' => [Role::ADMIN, 'Paris'],
        'user' => [Role::USER, 'Lyon'],
        'camille' => [Role::USER, 'Lyon'],
        'nathan' => [Role::USER, 'Marseille'],
        'ines' => [Role::USER, 'Toulouse'],
        'hugo' => [Role::USER, 'Bordeaux'],
        'chloe' => [Role::USER, 'Lille'],
        'louis' => [Role::USER, 'Nantes'],
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $cities = [];
        foreach (self::CITIES as $name) {
            $cities[$name] = (new City())->setName($name);
            $manager->persist($cities[$name]);
        }

        foreach (self::USERS as $login => [$role, $city]) {
            $user = (new User())
                ->setLogin($login)
                ->setRole($role)
                ->setCity($cities[$city]);
            $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));
            $manager->persist($user);
        }

        foreach ($this->getAdvices() as [$content, $months]) {
            $manager->persist((new Advice())->setContent($content)->setMonths($months));
        }

        $manager->flush();
    }

    /**
     * @return list<array{string, list<Month>}>
     */
    private function getAdvices(): array
    {
        return [
            ['Alimentez le composteur avec les déchets de cuisine et de jardin, en alternant matières vertes et matières brunes.', Month::cases()],
            ['Taillez les arbres fruitiers à pépins (pommiers, poiriers) en dehors des périodes de gel.', [Month::JANUARY, Month::FEBRUARY]],
            ['Commandez vos graines et vérifiez l\'état de vos outils avant le retour du printemps.', [Month::JANUARY]],
            ['Protégez les plantes fragiles du gel avec un voile d\'hivernage.', [Month::JANUARY, Month::FEBRUARY, Month::DECEMBER]],
            ['Semez sous abri les tomates, les poivrons et les aubergines, qui demandent une longue période de culture.', [Month::FEBRUARY, Month::MARCH]],
            ['Plantez l\'ail, l\'échalote et l\'oignon dès que le sol n\'est plus gelé.', [Month::FEBRUARY, Month::MARCH]],
            ['Semez en pleine terre les radis, les carottes, les épinards et les petits pois.', [Month::MARCH, Month::APRIL]],
            ['Apportez du compost mûr sur les planches de culture avant les semis.', [Month::MARCH]],
            ['Divisez les touffes de plantes vivaces (hostas, asters) pour les rajeunir et les multiplier.', [Month::MARCH, Month::APRIL, Month::SEPTEMBER, Month::OCTOBER]],
            ['Plantez les pommes de terre quand la température du sol atteint 10 °C.', [Month::APRIL, Month::MAY]],
            ['Installez des œillets d\'Inde près des tomates pour éloigner certains ravageurs.', [Month::APRIL, Month::MAY]],
            ['Surveillez les pucerons et favorisez les coccinelles plutôt que les traitements chimiques.', [Month::APRIL, Month::MAY, Month::JUNE]],
            ['Plantez les tomates, les courgettes et les concombres en pleine terre après les Saints de glace, à la mi-mai.', [Month::MAY]],
            ['Paillez le pied des légumes pour garder l\'humidité du sol et limiter les mauvaises herbes.', [Month::MAY, Month::JUNE]],
            ['Récupérez l\'eau de pluie pour arroser le potager.', [Month::MAY, Month::JUNE, Month::JULY]],
            ['Supprimez les gourmands des tomates pour favoriser la production de fruits.', [Month::JUNE, Month::JULY]],
            ['Arrosez le soir ou tôt le matin, au pied des plantes, pour limiter l\'évaporation.', [Month::JUNE, Month::JULY, Month::AUGUST]],
            ['Récoltez les légumes régulièrement : une courgette cueillie jeune relance la production.', [Month::JULY, Month::AUGUST]],
            ['Prélevez des boutures de rosiers, de lavande et d\'hortensias.', [Month::AUGUST]],
            ['Semez la mâche et les épinards d\'hiver pour les récoltes d\'automne.', [Month::AUGUST, Month::SEPTEMBER]],
            ['Récoltez les graines des plantes les plus vigoureuses et faites-les sécher pour l\'année suivante.', [Month::SEPTEMBER]],
            ['Semez un engrais vert (phacélie, moutarde) sur les parcelles libres pour protéger le sol pendant l\'hiver.', [Month::SEPTEMBER, Month::OCTOBER]],
            ['Plantez les bulbes à floraison printanière : tulipes, narcisses et crocus.', [Month::SEPTEMBER, Month::OCTOBER, Month::NOVEMBER]],
            ['Rentrez les plantes en pot sensibles au froid avant les premières gelées.', [Month::OCTOBER]],
            ['Récoltez les courges avant les gelées et stockez-les dans un local sec et aéré.', [Month::OCTOBER]],
            ['Ramassez les feuilles mortes pour faire du terreau de feuilles ou pailler les massifs.', [Month::OCTOBER, Month::NOVEMBER]],
            ['Plantez les arbres et les arbustes à racines nues : « À la Sainte-Catherine, tout bois prend racine ».', [Month::NOVEMBER]],
            ['Videz et rangez les tuyaux d\'arrosage pour éviter qu\'ils éclatent avec le gel.', [Month::NOVEMBER, Month::DECEMBER]],
            ['Installez des mangeoires et des nichoirs pour les oiseaux, qui mangent de nombreux ravageurs du jardin.', [Month::DECEMBER, Month::JANUARY]],
            ['Faites le bilan de l\'année et préparez le plan de rotation des cultures.', [Month::DECEMBER]],
        ];
    }
}
