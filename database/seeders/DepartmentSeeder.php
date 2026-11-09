<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Cardiology',
                'description' => 'Heart and vascular system diagnosis and treatment.',
                'status' => 1
            ],
            [
                'name' => 'Neurology',
                'description' => 'Brain, spinal cord, and nervous system care.',
                'status' => 1
            ],
            [
                'name' => 'Pediatrics',
                'description' => 'Specialized medical care for infants, children, and adolescents.',
                'status' => 1
            ],
            [
                'name' => 'Orthopedics',
                'description' => 'Musculoskeletal system, bones, joints, and ligaments treatment.',
                'status' => 1
            ],
            [
                'name' => 'General Medicine',
                'description' => 'Primary care, diagnosis, and non-surgical treatment of adult diseases.',
                'status' => 1
            ],
            [
                'name' => 'General Surgery',
                'description' => 'Surgical treatments for abdominal contents, thyroid, and hernias.',
                'status' => 1
            ],
            [
                'name' => 'Emergency',
                'description' => 'Immediate treatment of acute illnesses and trauma.',
                'status' => 1
            ]
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(['name' => $dept['name']], $dept);
        }
    }
}
