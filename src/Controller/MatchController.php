<?php

namespace App\Controller;

use App\Entity\GameMatch;
use App\Entity\Team;
use App\Repository\GameMatchRepository;
use App\Service\PredictionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/matchs')]
class MatchController extends AbstractController
{
    #[Route('/', name: 'match_index')]
    public function index(
        GameMatchRepository $repo,
        Request $request
    ): Response {

        $q = $request->query->get('q');

        if ($q) {
            $matchs = $repo->createQueryBuilder('m')
                ->where('m.equipe1 LIKE :q OR m.equipe2 LIKE :q')
                ->setParameter('q', '%' . $q . '%')
                ->orderBy('m.dateMatch', 'ASC')
                ->addOrderBy('m.heureMatch', 'ASC')
                ->getQuery()
                ->getResult();
        } else {
            $matchs = $repo->findBy([], [
                'dateMatch' => 'ASC',
                'heureMatch' => 'ASC'
            ]);
        }

        return $this->render('match/index.html.twig', [
            'matchs' => $matchs,
            'q' => $q
        ]);
    }

    #[Route('/new', name: 'match_new')]
    #[Route('/{id}/edit', name: 'match_edit', requirements: ['id' => '\d+'])]
    public function form(
        Request $request,
        EntityManagerInterface $em,
        ?GameMatch $match = null
    ): Response {

        $match ??= new GameMatch();

        $form = $this->createFormBuilder($match)

            ->add('team1', EntityType::class, [
                'class' => Team::class,
                'choice_label' => 'name',
                'placeholder' => 'Équipe 1',
                'required' => false,
            ])

            ->add('team2', EntityType::class, [
                'class' => Team::class,
                'choice_label' => 'name',
                'placeholder' => 'Équipe 2',
                'required' => false,
            ])

            ->add('dateMatch', TextType::class, [
                'label' => 'Date du match',
                'attr' => [
                    'placeholder' => 'YYYY-MM-DD'
                ]
            ])

            ->add('heureMatch', TextType::class, [
                'label' => 'Heure du match',
                'required' => false,
                'attr' => [
                    'placeholder' => 'HH:MM'
                ]
            ])

            ->add('score', TextType::class, [
                'label' => 'Score',
                'attr' => [
                    'placeholder' => '0-0'
                ]
            ])

            ->add('etat', ChoiceType::class, [
                'label' => 'État',
                'choices' => [
                    'À venir' => 'A_VENIR',
                    'En cours' => 'EN_COURS',
                    'Terminé' => 'TERMINE',
                ],
            ])

            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            if (
                $match->getTeam1()
                && $match->getTeam2()
                && $match->getTeam1()->getId() === $match->getTeam2()->getId()
            ) {

                $this->addFlash(
                    'error',
                    'Les équipes doivent être différentes.'
                );

            } elseif (
                !preg_match('/^\d+-\d+$/', (string) $match->getScore())
            ) {

                $this->addFlash(
                    'error',
                    'Score invalide. Format attendu : 2-1'
                );

            } else {

                if ($match->getTeam1()) {
                    $match->setEquipe1(
                        $match->getTeam1()->getName()
                    );
                }

                if ($match->getTeam2()) {
                    $match->setEquipe2(
                        $match->getTeam2()->getName()
                    );
                }

                $em->persist($match);
                $em->flush();

                $this->addFlash(
                    'success',
                    'Match enregistré avec succès.'
                );

                return $this->redirectToRoute('match_index');
            }
        }

        return $this->render('match/form.html.twig', [
            'form' => $form,
            'match' => $match
        ]);
    }

    #[Route('/{id}', name: 'match_show', requirements: ['id' => '\d+'])]
    public function show(GameMatch $match): Response
    {
        return $this->render('match/show.html.twig', [
            'match' => $match
        ]);
    }

    #[Route('/{id}/prediction', name: 'match_prediction', requirements: ['id' => '\d+'])]
    public function prediction(
        GameMatch $match,
        PredictionService $prediction
    ): Response {

        return $this->render('match/prediction.html.twig', [
            'match' => $match,
            'prediction' => $prediction->predire($match)
        ]);
    }

    #[Route('/{id}/delete', name: 'match_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        GameMatch $match,
        EntityManagerInterface $em
    ): Response {

        if (
            $this->isCsrfTokenValid(
                'delete' . $match->getId(),
                $request->request->get('_token')
            )
        ) {

            $em->remove($match);
            $em->flush();

            $this->addFlash(
                'success',
                'Match supprimé.'
            );
        }

        return $this->redirectToRoute('match_index');
    }
}