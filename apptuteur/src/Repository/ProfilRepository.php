<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

use Doctrine\DBAL\Types\Types;

/**
 * @extends ServiceEntityRepository<Profil>
 */
class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    //    /**
    //     * @return Profil[] Returns an array of Profil objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Profil
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }



    public function rechercher(string $ville, string $pseudo): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.pseudo', 'ASC');
        if ($ville != '') {
            $qb->andWhere('p.ville = :ville')
                ->setParameter('ville', $ville);
        }
        if ($pseudo != '') {  // Querybuilder
            $qb->andWhere('p.pseudo LIKE :pseudo')
                ->setParameter('pseudo', '%' . $pseudo . '%');
        }
        return $qb->getQuery()->getResult();
    }



    /** @return Profil[] 
     * ajoutée du TP
     */
    public function decouvrir(array $exclus, string $ville, ?int $ageMin, ?int $ageMax): array
    {
        $aujourdhui = new \DateTimeImmutable('today');
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->andWhere('p.id NOT IN (:exclus)')
            ->setParameter('exclus', $exclus)
            ->orderBy('p.dateInscription', 'DESC');
        if ($ville !== '') {
            $qb->andWhere('p.ville LIKE :ville')
                ->setParameter('ville', '%' . $ville . '%');
        }
        if ($ageMin !== null) {
            // âge >= ageMin <=> né au plus tard il y a ageMin ans
            $qb->andWhere('p.dateNaissance <= :neAvant')
                ->setParameter(
                    'neAvant',
                    $aujourdhui->modify("-{$ageMin} years"),
                    Types::DATE_IMMUTABLE
                );
        }
        if ($ageMax !== null) {
            $ageMaxPlusUn = $ageMax + 1;
            $qb->andWhere('p.dateNaissance > :neApres')
                ->setParameter('neApres', $aujourdhui->modify("-{$ageMaxPlusUn} years"), Types::DATE_IMMUTABLE);
        }
        return $qb->getQuery()->getResult();
    }



    // Nombre de profils actifs par ville (du TP)
    public function compterParVille(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.ville AS ville, COUNT(p.id) AS nombre')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->groupBy('p.ville')
            ->orderBy('nombre', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }



    // Les pseudos qui ont eu le plus de coeurs
    public function lesPlusAimes(int $limite = 3): array
    {
        return $this->createQueryBuilder('c')
            ->select('d.pseudo AS pseudo, COUNT(c.id) AS nombre')
            ->join('c.destinataire', 'd')
            ->groupBy('d.id, d.pseudo')
            ->orderBy('nombre', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getArrayResult();
    }
}
