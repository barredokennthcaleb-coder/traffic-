<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Database\ViolationTypeCatalog;
use App\Models\ViolationTypeModel;

class ViolationTypeController extends BaseController
{
    protected $violationTypeModel;

    public function __construct()
    {
        $this->violationTypeModel = new ViolationTypeModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Violation Types',
            'violationTypes' => $this->violationTypeModel
                ->orderBy('category', 'ASC')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('violation_name', 'ASC')
                ->findAll(),
            'categories' => array_values(ViolationTypeCatalog::categories()),
        ];
        return view('admin/violation_types/index', $data);
    }

    public function store()
    {
        $category = trim((string) $this->request->getPost('category'));

        $data = [
            'violation_name' => trim($this->request->getPost('violation_name')),
            'description'    => trim($this->request->getPost('description')),
            'category'       => $category !== '' ? $category : null,
            'sort_order'     => $category !== '' ? $this->nextSortOrder($category) : 0,
            'fine_amount'    => $this->request->getPost('fine_amount'),
            'points'         => $this->request->getPost('points') ?? 0,
            'status'         => $this->request->getPost('status') ?? 'active',
        ];

        if ($this->violationTypeModel->save($data)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => 'Violation type added successfully.',
                    'data' => $this->violationTypeModel->find($this->violationTypeModel->insertID())
                ]);
            }
            return redirect()->to(base_url('violation-types'))->with('success', 'Violation type added successfully.');
        } else {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'errors' => $this->violationTypeModel->errors()
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $this->violationTypeModel->errors());
        }
    }

    public function update($id = null)
    {
        $id = $this->request->getPost('id'); // Get ID from POST for AJAX compatibility
        $violationType = $this->violationTypeModel->find($id);
        
        if (!$violationType) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Violation type not found.']);
            }
            return redirect()->to(base_url('violation-types'))->with('error', 'Violation type not found.');
        }

        $category = trim((string) $this->request->getPost('category'));
        $category = $category !== '' ? $category : null;
        $sortOrder = (int) ($violationType['sort_order'] ?? 0);

        if (($violationType['category'] ?? null) !== $category) {
            $sortOrder = $category !== null ? $this->nextSortOrder($category) : 0;
        }

        $data = [
            'id'             => $id,
            'violation_name' => trim($this->request->getPost('violation_name')),
            'description'    => trim($this->request->getPost('description')),
            'category'       => $category,
            'sort_order'     => $sortOrder,
            'fine_amount'    => $this->request->getPost('fine_amount'),
            'points'         => $this->request->getPost('points') ?? 0,
            'status'         => $this->request->getPost('status') ?? 'active',
        ];

        if ($this->violationTypeModel->save($data)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => 'Violation type updated successfully.',
                    'data' => $this->violationTypeModel->find($id)
                ]);
            }
            return redirect()->to(base_url('violation-types'))->with('success', 'Violation type updated successfully.');
        } else {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'errors' => $this->violationTypeModel->errors()
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $this->violationTypeModel->errors());
        }
    }

    public function delete($id = null)
    {
        $violationType = $this->violationTypeModel->find($id);
        
        if (!$violationType) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Violation type not found.']);
            }
            return redirect()->to(base_url('violation-types'))->with('error', 'Violation type not found.');
        }

        if ($this->violationTypeModel->delete($id)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'success', 'message' => 'Violation type deleted successfully.']);
            }
            return redirect()->to(base_url('violation-types'))->with('success', 'Violation type deleted successfully.');
        } else {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Failed to delete violation type.']);
            }
            return redirect()->to(base_url('violation-types'))->with('error', 'Failed to delete violation type.');
        }
    }

    private function nextSortOrder(string $category): int
    {
        $row = $this->violationTypeModel
            ->selectMax('sort_order')
            ->where('category', $category)
            ->first();

        return (int) ($row['sort_order'] ?? 0) + 1;
    }
}
