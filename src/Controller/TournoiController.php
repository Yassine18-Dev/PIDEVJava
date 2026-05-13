<?php

namespace App\Controller;

use App\Entity\Tournoi;
use App\Entity\Team;
use App\Entity\InscriptionTeamTournoi;
use App\Repository\InscriptionTeamTournoiRepository;
use App\Repository\TournoiRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/tournois')]
class TournoiController extends AbstractController
{
    #[Route('/', name: 'tournoi_index')]
    public function index(TournoiRepository $repo): Response
    {
        return $this->render('tournoi/index.html.twig', [
            'tournois' => $repo->findBy([], ['dateDebut' => 'ASC'])
        ]);
    }

    #[Route('/new', name: 'tournoi_new')]
    #[Route('/{id}/edit', name: 'tournoi_edit')]
    public function form(Request $request, EntityManagerInterface $em, ?Tournoi $tournoi = null): Response
    {
        $tournoi ??= new Tournoi();

        $form = $this->createFormBuilder($tournoi)
            ->add('nom', TextType::class, [
                'label' => 'Nom du tournoi'
            ])
            ->add('lieu', TextType::class, [
                'label' => 'Lieu',
                'required' => false
            ])
            ->add('dateDebut', TextType::class, [
                'label' => 'Date début',
                'attr' => [
                    'placeholder' => 'YYYY-MM-DD'
                ]
            ])
            ->add('dateFin', TextType::class, [
                'label' => 'Date fin',
                'attr' => [
                    'placeholder' => 'YYYY-MM-DD'
                ]
            ])
            ->add('prixInscription', MoneyType::class, [
                'label' => 'Prix inscription',
                'currency' => 'EUR'
            ])
            ->add('maxParticipants', IntegerType::class, [
                'label' => 'Nombre maximum de participants'
            ])
            ->add('discountPrice', MoneyType::class, [
                'label' => 'Prix promotionnel',
                'required' => false,
                'currency' => 'EUR'
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($tournoi);
            $em->flush();

            $this->addFlash('success', 'Tournoi enregistré avec succès.');

            return $this->redirectToRoute('tournoi_index');
        }

        return $this->render('tournoi/form.html.twig', [
            'form' => $form,
            'tournoi' => $tournoi
        ]);
    }

   #[Route('/{id}', name: 'tournoi_show', requirements: ['id' => '\d+'])]
public function show(Tournoi $tournoi, \App\Repository\TeamRepository $teamRepository): Response
{
    return $this->render('tournoi/show.html.twig', [
        'tournoi' => $tournoi,
        'teams' => $teamRepository->findAll(),
    ]);
}

    #[Route('/{id}/delete', name: 'tournoi_delete', methods: ['POST'])]
    public function delete(Request $request, Tournoi $tournoi, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $tournoi->getId(), $request->request->get('_token'))) {
            $em->remove($tournoi);
            $em->flush();

            $this->addFlash('success', 'Tournoi supprimé.');
        }

        return $this->redirectToRoute('tournoi_index');
    }

    #[Route('/{id}/inscrire-team/{team}', name: 'tournoi_inscrire_team')]
    public function inscrireTeam(
        Tournoi $tournoi,
        Team $team,
        EntityManagerInterface $em,
        InscriptionTeamTournoiRepository $inscriptions
    ): Response {
        if ($inscriptions->findOneBy(['tournoi' => $tournoi, 'team' => $team])) {
            $this->addFlash('success', 'Cette team est déjà inscrite à ce tournoi.');
        } elseif ($tournoi->isFull()) {
            $this->addFlash('success', 'Ce tournoi est complet.');
        } else {
            $inscription = (new InscriptionTeamTournoi())
                ->setTournoi($tournoi)
                ->setTeam($team)
                ->setDateInscription(date('Y-m-d H:i'))
                ->setStatut('CONFIRMED')
                ->setMontant($tournoi->getPrixFinal());

            $tournoi->incrementParticipants();

            $em->persist($inscription);
            $em->flush();

            $this->addFlash('success', 'Team inscrite. Prix appliqué : ' . $tournoi->getPrixFinal() . ' €');
        }

        return $this->redirectToRoute('tournoi_show', [
            'id' => $tournoi->getId()
        ]);
    }

    #[Route('/inscription-team/{id}/delete', name: 'tournoi_desinscrire_team', methods: ['POST'])]
    public function desinscrireTeam(
        InscriptionTeamTournoi $inscription,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $tournoi = $inscription->getTournoi();

        if ($this->isCsrfTokenValid('delete_inscription' . $inscription->getId(), $request->request->get('_token'))) {
            if ($tournoi) {
                $tournoi->decrementParticipants();
            }

            $em->remove($inscription);
            $em->flush();

            $this->addFlash('success', 'Inscription team supprimée.');
        }

        return $this->redirectToRoute('tournoi_show', [
            'id' => $tournoi?->getId()
        ]);
    }


}