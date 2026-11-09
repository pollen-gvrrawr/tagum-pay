<?php

namespace Database\Seeders;

use App\Models\LoanType;
use Illuminate\Database\Seeder;

class LoanTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        LoanType::create([
            'loan_type_name' => 'Tuition Fee Loan',
            'description' => 'Covers tuition fees for the semester or school year in college, senior high school, or vocational school.',
        ]);
        LoanType::create([
            'loan_type_name' => 'Enrollment and Miscellaneous Fee Loan',
            'description' => 'Covers enrollment, registration, laboratory, and other miscellaneous school fees.',
        ]);
        LoanType::create([
            'loan_type_name' => 'School Supplies and Equipment Loan',
            'description' => 'For books, uniforms, school supplies, and gadgets needed for studying such as laptops or tablets.',
        ]);
        LoanType::create([
            'loan_type_name' => 'Board Exam Review Loan',
            'description' => 'Covers review center fees and board or licensure exam fees for graduates.',
        ]);
        LoanType::create([
            'loan_type_name' => 'Graduate Studies Loan',
            'description' => 'For members or their dependents taking up a master\'s or doctorate degree.',
        ]);
        LoanType::create([
            'loan_type_name' => 'Thesis and Research Loan',
            'description' => 'Covers thesis, capstone, or research project expenses such as materials, printing, and binding.',
        ]);
    }
}
