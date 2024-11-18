<?php

namespace App\Controller;

use App\Entity\LeaveRequest;
use App\Repository\EmployeeRepository;
use App\Repository\LeaveRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/leaves', name: 'api_leaves_')]
#[IsGranted('ROLE_USER')]
class LeaveRequestController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface  $em,
        private LeaveRequestRepository  $repo,
        private EmployeeRepository      $employeeRepo,
        private ValidatorInterface      $validator,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'status'     => $request->query->get('status'),
            'type'       => $request->query->get('type'),
            'employeeId' => $request->query->get('employeeId'),
        ];

        $leaves = $this->repo->findFiltered($filters);

        return $this->json([
            'total' => count($leaves),
            'data'  => array_map(fn($lr) => $this->serialize($lr), $leaves),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(LeaveRequest $leave): JsonResponse
    {
        return $this->json($this->serialize($leave));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data  = json_decode($request->getContent(), true);
        $leave = new LeaveRequest();

        $error = $this->hydrate($leave, $data);
        if ($error) return $error;

        $errors = $this->validator->validate($leave);
        if (count($errors) > 0) return $this->validationError($errors);

        // Check for overlapping leaves
        if ($this->repo->hasOverlap($leave->getEmployee(), $leave->getStartDate(), $leave->getEndDate())) {
            return $this->json(['error' => 'Une demande de congé existe déjà sur cette période.'], 409);
        }

        $this->em->persist($leave);
        $this->em->flush();

        return $this->json($this->serialize($leave), 201);
    }

    #[Route('/{id}/approve', name: 'approve', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function approve(LeaveRequest $leave, Request $request): JsonResponse
    {
        if ($leave->getStatus() !== LeaveRequest::STATUS_PENDING) {
            return $this->json(['error' => 'Cette demande a déjà été traitée.'], 409);
        }

        $data = json_decode($request->getContent(), true);
        $leave->setStatus(LeaveRequest::STATUS_APPROVED);
        $leave->setAdminComment($data['comment'] ?? null);
        $leave->setProcessedAt(new \DateTimeImmutable());

        $this->em->flush();
        return $this->json($this->serialize($leave));
    }

    #[Route('/{id}/reject', name: 'reject', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function reject(LeaveRequest $leave, Request $request): JsonResponse
    {
        if ($leave->getStatus() !== LeaveRequest::STATUS_PENDING) {
            return $this->json(['error' => 'Cette demande a déjà été traitée.'], 409);
        }

        $data = json_decode($request->getContent(), true);
        $leave->setStatus(LeaveRequest::STATUS_REJECTED);
        $leave->setAdminComment($data['comment'] ?? null);
        $leave->setProcessedAt(new \DateTimeImmutable());

        $this->em->flush();
        return $this->json($this->serialize($leave));
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(LeaveRequest $leave): JsonResponse
    {
        $this->em->remove($leave);
        $this->em->flush();
        return $this->json(['message' => 'Demande supprimée.']);
    }

    private function hydrate(LeaveRequest $lr, array $data): ?JsonResponse
    {
        if (isset($data['employeeId'])) {
            $emp = $this->employeeRepo->find($data['employeeId']);
            if (!$emp) return $this->json(['error' => 'Employé introuvable.'], 404);
            $lr->setEmployee($emp);
        }
        if (isset($data['type']))      $lr->setType($data['type']);
        if (isset($data['startDate'])) $lr->setStartDate(new \DateTime($data['startDate']));
        if (isset($data['endDate']))   $lr->setEndDate(new \DateTime($data['endDate']));
        if (isset($data['reason']))    $lr->setReason($data['reason']);
        return null;
    }

    private function serialize(LeaveRequest $lr): array
    {
        return [
            'id'           => $lr->getId(),
            'employee'     => $lr->getEmployee() ? [
                'id'       => $lr->getEmployee()->getId(),
                'fullName' => $lr->getEmployee()->getFullName(),
            ] : null,
            'type'         => $lr->getType(),
            'startDate'    => $lr->getStartDate()?->format('Y-m-d'),
            'endDate'      => $lr->getEndDate()?->format('Y-m-d'),
            'duration'     => $lr->getDurationInDays(),
            'status'       => $lr->getStatus(),
            'reason'       => $lr->getReason(),
            'adminComment' => $lr->getAdminComment(),
            'processedAt'  => $lr->getProcessedAt()?->format('Y-m-d H:i:s'),
            'createdAt'    => $lr->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }

    private function validationError($errors): JsonResponse
    {
        $messages = [];
        foreach ($errors as $e) {
            $messages[$e->getPropertyPath()] = $e->getMessage();
        }
        return $this->json(['errors' => $messages], 422);
    }
}
