<?php

namespace App\Controller;

use App\Entity\Employee;
use App\Repository\DepartmentRepository;
use App\Repository\EmployeeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/employees', name: 'api_employees_')]
#[IsGranted('ROLE_USER')]
class EmployeeController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private EmployeeRepository     $repo,
        private DepartmentRepository   $deptRepo,
        private ValidatorInterface     $validator,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search'       => $request->query->get('search'),
            'department'   => $request->query->get('department'),
            'status'       => $request->query->get('status'),
            'contractType' => $request->query->get('contractType'),
        ];

        $page    = max(1, (int) $request->query->get('page', 1));
        $limit   = min(50, max(5, (int) $request->query->get('limit', 10)));
        $sortBy  = $request->query->get('sortBy', 'lastName');
        $sortDir = strtoupper($request->query->get('sortDir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        [$employees, $total] = $this->repo->findFiltered($filters, $page, $limit, $sortBy, $sortDir);

        return $this->json([
            'total'      => $total,
            'page'       => $page,
            'limit'      => $limit,
            'totalPages' => (int) ceil($total / $limit),
            'data'       => array_map(fn($e) => $this->serialize($e), $employees),
        ]);
    }

    #[Route('/stats', name: 'stats', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function stats(): JsonResponse
    {
        return $this->json($this->repo->getStats());
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Employee $employee): JsonResponse
    {
        return $this->json($this->serialize($employee, true));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $employee = new Employee();
        $error = $this->hydrate($employee, $data);
        if ($error) return $error;

        $errors = $this->validator->validate($employee);
        if (count($errors) > 0) return $this->validationError($errors);

        $this->em->persist($employee);
        $this->em->flush();

        return $this->json($this->serialize($employee), 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Employee $employee, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $error = $this->hydrate($employee, $data);
        if ($error) return $error;

        $errors = $this->validator->validate($employee);
        if (count($errors) > 0) return $this->validationError($errors);

        $this->em->flush();
        return $this->json($this->serialize($employee));
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Employee $employee): JsonResponse
    {
        $this->em->remove($employee);
        $this->em->flush();
        return $this->json(['message' => 'Employé supprimé.']);
    }

    private function hydrate(Employee $e, array $data): ?JsonResponse
    {
        if (isset($data['firstName']))    $e->setFirstName($data['firstName']);
        if (isset($data['lastName']))     $e->setLastName($data['lastName']);
        if (isset($data['email']))        $e->setEmail($data['email']);
        if (isset($data['phone']))        $e->setPhone($data['phone']);
        if (isset($data['position']))     $e->setPosition($data['position']);
        if (isset($data['salary']))       $e->setSalary($data['salary']);
        if (isset($data['status']))       $e->setStatus($data['status']);
        if (isset($data['contractType'])) $e->setContractType($data['contractType']);
        if (isset($data['hireDate']))     $e->setHireDate(new \DateTime($data['hireDate']));
        if (isset($data['birthDate']))    $e->setBirthDate(new \DateTime($data['birthDate']));

        if (isset($data['departmentId'])) {
            $dept = $this->deptRepo->find($data['departmentId']);
            if (!$dept) {
                return $this->json(['error' => 'Département introuvable.'], 404);
            }
            $e->setDepartment($dept);
        }

        return null;
    }

    private function serialize(Employee $e, bool $withLeaves = false): array
    {
        $data = [
            'id'           => $e->getId(),
            'firstName'    => $e->getFirstName(),
            'lastName'     => $e->getLastName(),
            'fullName'     => $e->getFullName(),
            'email'        => $e->getEmail(),
            'phone'        => $e->getPhone(),
            'position'     => $e->getPosition(),
            'salary'       => $e->getSalary(),
            'status'       => $e->getStatus(),
            'contractType' => $e->getContractType(),
            'hireDate'     => $e->getHireDate()?->format('Y-m-d'),
            'birthDate'    => $e->getBirthDate()?->format('Y-m-d'),
            'department'   => $e->getDepartment() ? [
                'id'   => $e->getDepartment()->getId(),
                'name' => $e->getDepartment()->getName(),
            ] : null,
            'pendingLeaves' => $e->getPendingLeaveCount(),
            'createdAt'    => $e->getCreatedAt()->format('Y-m-d'),
        ];

        if ($withLeaves) {
            $data['leaveRequests'] = $e->getLeaveRequests()->map(fn($lr) => [
                'id'        => $lr->getId(),
                'type'      => $lr->getType(),
                'startDate' => $lr->getStartDate()?->format('Y-m-d'),
                'endDate'   => $lr->getEndDate()?->format('Y-m-d'),
                'duration'  => $lr->getDurationInDays(),
                'status'    => $lr->getStatus(),
                'reason'    => $lr->getReason(),
            ])->toArray();
        }

        return $data;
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
