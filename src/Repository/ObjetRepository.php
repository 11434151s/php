<?php

namespace App\Repository;

use App\Entity\Objet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Objet>
 */
class ObjetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Objet::class);
    }

    /**
     * Recherche et filtrage des objets
     * @param string $search Terme de recherche (titre, description, type)
     * @param string $categorie Filtre par catégorie
     * @param string $statut Filtre par statut
     * @return Objet[]
     */
    public function search(string $search = '', string $categorie = '', string $statut = ''): array
    {
        $qb = $this->createQueryBuilder('o');

        if (!empty($search)) {
            $qb->andWhere('o.Titre LIKE :search OR o.Description LIKE :search OR o.Type LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        if (!empty($categorie)) {
            $qb->andWhere('o.Categorie = :categorie')
               ->setParameter('categorie', $categorie);
        }

        if (!empty($statut)) {
            $qb->andWhere('o.Statut = :statut')
               ->setParameter('statut', $statut);
        }

        return $qb->orderBy('o.DatePublication', 'DESC')
                  ->getQuery()
                  ->getResult();
    }
}
