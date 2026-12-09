<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\Measurement;
use App\Entity\Project;
use App\Entity\Quote;
use App\Entity\QuoteLine;
use App\Entity\User;
use App\Form\QuoteLineType;
use App\Security\Voter\ProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class QuoteController extends AbstractController
{
    #[Route('/chantiers/{id}/devis/nouveau', name: 'app_quote_new', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function new(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('create_quote_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $quote = (new Quote())
            ->setProject($project);
        $entityManager->persist($quote);
        $entityManager->flush();

        $quoteId = $quote->getId() ?? throw new \LogicException('The quote must have an identifier after persistence.');
        $createdAt = $quote->getCreatedAt() ?? throw new \LogicException('The quote must have a creation date.');
        $quote->setReference(sprintf('DEV-%s-%06d', $createdAt->format('Y'), $quoteId));
        $entityManager->flush();

        return $this->redirectToRoute('app_quote_show', ['id' => $quote->getId()]);
    }

    #[Route('/devis/{id}', name: 'app_quote_show', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function show(Quote $quote, Request $request, EntityManagerInterface $entityManager): Response
    {
        $project = $quote->getProject() ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        if ($request->isMethod('POST')) {
            $this->denyAccessUnlessGranted(ProjectVoter::EDIT, $project);
            if (!$quote->isDraft()) {
                throw $this->createNotFoundException();
            }
        }

        $user = $this->currentUser();
        $line = new QuoteLine();
        $form = $this->createForm(QuoteLineType::class, $line, [
            'project' => $project,
            'user' => $user,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $company = $user->getCompany();
            $hourlyRate = $company?->getHourlyRate();
            if (null === $hourlyRate) {
                $this->addFlash('error', 'Renseignez le taux horaire de votre entreprise dans le profil avant de chiffrer une ligne.');

                return $this->renderQuote($quote, $form->createView(), $hourlyRate, Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $measurement = $line->getMeasurement() ?? throw $this->createAccessDeniedException();
            $kit = $line->getKit() ?? throw $this->createAccessDeniedException();
            if (
                $measurement->getZone()?->getProject()?->getId() !== $project->getId()
                || $kit->getUser()?->getId() !== $user->getId()
                || !in_array($measurement->getSurfaceCategory(), [Measurement::CATEGORY_VERTICAL, Measurement::CATEGORY_HORIZONTAL], true)
            ) {
                throw $this->createAccessDeniedException();
            }

            $calculation = $kit->calculateForMeasurement($measurement, $hourlyRate);
            $totalHt = $calculation['total']
                ?? throw new \LogicException('A configured hourly rate must produce a quote total.');
            $laborHours = $calculation['labor_hours']
                ?? throw new \LogicException('A configured hourly rate must produce labor hours.');
            $laborCost = $calculation['labor_total']
                ?? throw new \LogicException('A configured hourly rate must produce labor cost.');
            $vatRate = (float) ($line->getVatRate()
                ?? throw new \LogicException('A validated quote line must have a VAT rate.'));
            $vatAmount = round($totalHt * $vatRate / 100, 2);
            $label = trim((string) $line->getClientLabel());
            if ('' === $label) {
                $label = sprintf('%s — %s', $measurement->getName(), $kit->getName());
            }

            $materialsSnapshot = array_map(
                static fn (array $item): array => [
                    'name' => $item['material']->getName(),
                    'unit' => $item['material']->getUnit(),
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $item['total'],
                ],
                $calculation['materials'],
            );

            $line
                ->setQuote($quote)
                ->setClientLabel($label)
                ->setQuantity(number_format($calculation['area'], 4, '.', ''))
                ->setUnitPrice(number_format($totalHt / $calculation['area'], 4, '.', ''))
                ->setTotalPrice(number_format($totalHt, 2, '.', ''))
                ->setVatAmount(number_format($vatAmount, 2, '.', ''))
                ->setLaborHours(number_format($laborHours, 4, '.', ''))
                ->setLaborCost(number_format($laborCost, 2, '.', ''))
                ->setMaterialsSnapshot($materialsSnapshot);

            $quote->addQuoteLine($line);
            $quote->recalculateTotals();
            $entityManager->persist($line);
            $entityManager->flush();

            $this->addFlash('success', 'La ligne a été ajoutée au devis.');

            return $this->redirectToRoute('app_quote_show', ['id' => $quote->getId()]);
        }

        $statusCode = $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK;

        return $this->renderQuote($quote, $form->createView(), $user->getCompany()?->getHourlyRate(), $statusCode);
    }

    #[Route('/devis/{id}/lignes/{lineId}/supprimer', name: 'app_quote_line_delete', methods: ['POST'], requirements: ['id' => '\d+', 'lineId' => '\d+'])]
    public function deleteLine(Quote $quote, int $lineId, Request $request, EntityManagerInterface $entityManager): Response
    {
        $project = $quote->getProject() ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(ProjectVoter::EDIT, $project);

        if (!$quote->isDraft()) {
            throw $this->createNotFoundException();
        }

        $line = $quote->getQuoteLines()->filter(
            static fn (QuoteLine $quoteLine): bool => $quoteLine->getId() === $lineId,
        )->first();

        if (false === $line || !$this->isCsrfTokenValid('delete_quote_line_'.$lineId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $quote->removeQuoteLine($line);
        $entityManager->remove($line);
        $quote->recalculateTotals();
        $entityManager->flush();

        return $this->redirectToRoute('app_quote_show', ['id' => $quote->getId()]);
    }

    #[Route('/devis/{id}/envoyer', name: 'app_quote_mark_sent', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function markAsSent(Quote $quote, Request $request, EntityManagerInterface $entityManager): Response
    {
        $project = $quote->getProject() ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(ProjectVoter::EDIT, $project);

        if (!$quote->isDraft() || $quote->getQuoteLines()->isEmpty()) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('mark_quote_sent_'.$quote->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $quote->markAsSent();
        $entityManager->flush();

        return $this->redirectToRoute('app_quote_show', ['id' => $quote->getId()]);
    }

    #[Route('/devis/{id}/pdf', name: 'app_quote_pdf', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function pdf(Quote $quote): Response
    {
        $project = $quote->getProject() ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);
        if ($quote->getQuoteLines()->isEmpty()) {
            $this->addFlash('error', 'Ajoutez au moins une ligne avant de générer le PDF.');

            return $this->redirectToRoute('app_quote_show', ['id' => $quote->getId()]);
        }

        $company = $project->getClient()?->getCompany();
        if (!$this->hasLegalCompanyDetails($company)) {
            $this->addFlash('error', 'Complétez la raison sociale, le SIRET et l’adresse de l’entreprise avant de générer le PDF.');

            return $this->redirectToRoute('app_profile');
        }

        $html = $this->renderView('home/quote_pdf.html.twig', [
            'quote' => $quote,
            'company' => $company,
            'client' => $project->getClient(),
        ]);
        $options = new Options();
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        $filename = sprintf('%s.pdf', $quote->getReference());
        $disposition = HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename);

        return new Response($dompdf->output(), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
        ]);
    }

    private function renderQuote(
        Quote $quote,
        FormView $form,
        ?float $hourlyRate,
        int $statusCode = Response::HTTP_OK,
    ): Response
    {
        return $this->render('home/quote_show.html.twig', [
            'quote' => $quote,
            'lineForm' => $form,
            'hourlyRate' => $hourlyRate,
        ], new Response(status: $statusCode));
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function hasLegalCompanyDetails(?Company $company): bool
    {
        return null !== $company
            && '' !== trim((string) $company->getName())
            && 1 === preg_match('/^\d{14}$/D', (string) $company->getSiret())
            && '' !== trim((string) $company->getAddress());
    }
}
