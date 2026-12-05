<?php

namespace App\Repository;

use App\Entity\Advice;
use App\Enum\Month;
// The header that make:entity generates is the same in every repository.
// jscpd:ignore-start
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// jscpd:ignore-end

/**
 * @extends ServiceEntityRepository<Advice>
 */
class AdviceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Advice::class);
    }

    /**
     * @return list<Advice>
     */
    public function findByMonth(Month $month): array
    {
        $mapping = $this->createResultSetMappingBuilder('a');
        $query = $this->getEntityManager()
            ->createNativeQuery(\sprintf('SELECT %s FROM advice a WHERE a.months @> CAST(:months AS jsonb) ORDER BY a.id', $mapping->generateSelectClause()), $mapping)
            ->setParameter('months', json_encode([$month->value], \JSON_THROW_ON_ERROR));

        /** @var list<Advice> */
        return $query->getResult();
    }
}
