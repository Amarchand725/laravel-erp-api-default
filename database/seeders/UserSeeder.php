<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $status_id = Status::where("model", 'User')->where('name', 'active')->value('id');
        // ===== Create Admin =====
        $admin = User::updateOrCreate(
            [
                'email' => 'admin@inoviotech.com',
            ],
            [
                'status_id'         => $status_id,
                'name'              => 'Admin User',
                'username'          => 'admin_user',
                'avatar_id'         => null,
                'gender'            => 'M',
                'dob'               => '1985-01-01',
                'phone'             => '+923001112233',
                'two_factor'        => null,
                'notification'      => null,
                'password'          => bcrypt('secret'),
                'remember_token'    => Str::random(10),
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );

        $admin->syncRoles(['Admin']);

        // ===== Agent Users =====
        $users = [
            ['name' => 'James Reece', 'email' => 'rohail.ali@synexiotechnologies.com', 'username' => 'james_reece', 'role' => 'HOS(Head of sale)'],
            
            ['name' => 'Ali Tahir', 'email' => 'ali.tahir@synexiotechnologies.com', 'username' => 'ali_tahir', 'role' => 'Lead Gen'],
            ['name' => 'Faryal Hussain Ali', 'email' => 'faryal.hussain@synexiotechnologies.com', 'username' => 'faryal_hussain', 'role' => 'Lead Gen'],
            ['name' => 'Daniyal Ali', 'email' => 'daniyal.ali@synexiotechnologies.com', 'username' => 'daniyal_ali', 'role' => 'Lead Gen'],
            ['name' => 'Hassan Jamil', 'email' => 'hassan.jamil@synexiotechnologies.com', 'username' => 'hassan_jamil', 'role' => 'Lead Gen'],
            ['name' => 'Faalih Akhtar', 'email' => 'faalih.akhtar@synexiotechnologies.com', 'username' => 'faalih_akhtar', 'role' => 'Lead Gen'],
            ['name' => 'Amir Khan', 'email' => 'amir.khan@synexiotechnologies.com', 'username' => 'amir_khan', 'role' => 'Lead Gen'],
            ['name' => 'Abdul Rehman', 'email' => 'abdul.rehman@synexiotechnologies.com', 'username' => 'abdul_rehman', 'role' => 'Lead Gen'],
            ['name' => 'Yousuf Bukhari', 'email' => 'yousuf.bukhari@synexiotechnologies.com', 'username' => 'yousuf_bukhari', 'role' => 'Lead Gen'],
            ['name' => 'Ibrahim Suhail', 'email' => 'ibrahim.suhail@synexiotechnologies.com', 'username' => 'ibrahim_suhail', 'role' => 'Lead Gen'],
            ['name' => 'Naveed Habib', 'email' => 'naveed.habib@synexiotechnologies.com', 'username' => 'naveed_habib', 'role' => 'Lead Gen'],
            ['name' => 'Muhammad Muneeb', 'email' => 'muhammad.muneeb@synexiotechnologies.com', 'username' => 'muhammad_muneeb', 'role' => 'Lead Gen'],
            ['name' => 'Syeda Tazeen Bukhari', 'gender' => 'F', 'email' => 'tazeen.bukhari@synexiotechnologies.com', 'username' => 'tazeen_bukhari', 'role' => 'Lead Gen'],
            ['name' => 'Hanzala', 'email' => 'hanzala@synexiotechnologies.com', 'username' => 'hanzala', 'role' => 'Lead Gen'],
            ['name' => 'Rahma Arshad', 'email' => 'rahma.arshad@synexiotechnologies.com', 'username' => 'rahma_arshad', 'role' => 'Lead Gen'],
            ['name' => 'Faizan Ahmed', 'email' => 'faizan.ahmed@synexiotechnologies.com', 'username' => 'faizan_ahmed', 'role' => 'Lead Gen'],
            ['name' => 'Myra', 'gender' => 'F', 'email' => 'myra@synexiotechnologies.com', 'username' => 'myra', 'role' => 'Lead Gen'],
            ['name' => 'Aamir Ali', 'email' => 'aamir.ali@synexiotechnologies.com', 'username' => 'aamir_ali', 'role' => 'Lead Gen'],
            ['name' => 'Muhammad Owais', 'email' => 'muhammad.owais@synexiotechnologies.com', 'username' => 'muhammad_owais', 'role' => 'Lead Gen'],
            ['name' => 'Shanzay', 'email' => 'shanzay@synexiotechnologies.com', 'username' => 'shanzay', 'role' => 'Lead Gen'],
            ['name' => 'Muhammad Amaan', 'email' => 'muhammad.amaan@synexiotechnologies.com', 'username' => 'muhammad_amaan', 'role' => 'Lead Gen'],
            ['name' => 'Sameer', 'email' => 'sameer.ali@synexiotechnologies.com', 'username' => 'sameer_ali', 'role' => 'Lead Gen'],
            ['name' => 'Rida Rahim', 'gender' => 'F', 'email' => 'rida.rahim@synexiotechnologies.com', 'username' => 'rida_rahim', 'role' => 'Lead Gen'],
            ['name' => 'Muhammad Irsam', 'email' => 'muhammad.irsam@synexiotechnologies.com', 'username' => 'muhammad_irsam', 'role' => 'Lead Gen'],
            ['name' => 'Labhrainn Anthony', 'email' => 'labhrainn.anthony@synexiotechnologies.com', 'username' => 'labhrainn_anthony', 'role' => 'Lead Gen'],

            ['name' => 'Areesha Ali', 'gender' => 'F', 'email' => 'areesha@synexiotechnologies.com', 'username' => 'areesha', 'role' => 'QC Manager'],
            ['name' => 'Laiba Kamran', 'gender' => 'F', 'email' => 'laiba.kamran@synexiotechnologies.com', 'username' => 'laiba_kamran', 'role' => 'QC'],


            ['name' => 'Syed Rohail Sharma', 'email' => 'rohail.ali@synexiotechnologies.com', 'username' => 'rohail_ali', 'role' => 'Floor Manager'],

            ['name' => 'Rohaan Saeed', 'email' => 'rouhaan.saeed@synexiotechnologies.com', 'username' => 'rouhaan.saeed', 'role' => 'Closer'],
            ['name' => 'Maaz Ahmed', 'email' => 'maaz.ahmed@synexiotechnologies.com', 'username' => 'maaz_ahmed', 'role' => 'Closer'],
            ['name' => 'Maheen Ali', 'email' => 'maheen@synexiotechnologies.com', 'username' => 'maheen', 'role' => 'Closer'],
            ['name' => 'Daniyal', 'email' => 'muhammad.daniyal@synexiotechnologies.com', 'username' => 'muhammad_daniyal', 'role' => 'Closer'],
            ['name' => 'Huzaifa Faheem', 'email' => 'muhammad.huzaifa@synexiotechnologies.com', 'username' => 'muhammad_huzaifa', 'role' => 'Closer'],
            ['name' => 'Khushi Khan', 'gender' => 'F', 'email' => 'khushi.khan@synexiotechnologies.com', 'username' => 'khushi_khan', 'role' => 'Closer'],

            ['name' => 'Senior AM', 'email' => 'senior.am@synexiotechnologies.com', 'username' => 'senior_am', 'role' => 'Senior Account Manager'],
            ['name' => 'Nabeel', 'email' => 'nabeel.siddiqui@synexiotechnologies.com', 'username' => 'nabeel_siddiqui', 'role' => 'Account Manager'],

            ['name' => 'QA Manager', 'email' => 'qamanager@synexiotechnologies.com', 'username' => 'qa_manager', 'role' => 'QA Manager'],
            ['name' => 'Arsalan', 'email' => 'arsalan.qadri@synexiotechnologies.com', 'username' => 'arsalan_qadri', 'role' => 'QA / IUW'],

            ['name' => 'Raees Manager', 'email' => 'raeesm@synexiotechnologies.com', 'username' => 'raees_manager', 'role' => 'Ops Manager'],
            ['name' => 'Farzan', 'email' => 'farzan.raza@synexiotechnologies.com', 'username' => 'farzan_raza', 'role' => 'Ops'],

            ['name' => 'CSR Manager', 'email' => 'csrmanager@synexiotechnologies.com', 'username' => 'csrmanager', 'role' => 'CSR Manager'],
            ['name' => 'Raees', 'email' => 'raees@synexiotechnologies.com', 'username' => 'raees', 'role' => 'CSR (Support)'],

            ['name' => 'Noor ul Huda', 'email' => 'noor.ul.huda@synexiotecnologies.com', 'username' => 'noor_ul_huda', 'role' => 'Lead Gen'],
            ['name' => 'Insiya Shoukat', 'email' => 'insiya.shoukat@synexiotechnologies.com', 'username' => 'insiya_shoukat', 'role' => 'Lead Gen'],
            ['name' => 'Irfan Khalil', 'email' => 'irfan.khalil@synexiotechnologies.com', 'username' => 'irfan_khalil', 'role' => 'Lead Gen'],
            ['name' => 'Aryan Rafiq', 'email' => 'aryan.rafiq@synexiotechnologies.com', 'username' => 'aryan_rafiq', 'role' => 'Lead Gen'],
            ['name' => 'Quratulian Muqaddas', 'email' => 'quratulian.muqaddas@synexiotechnologies.com', 'username' => 'quratulian_muqaddas', 'role' => 'Lead Gen'],
            ['name' => 'Muhammad Shahzaib', 'email' => 'muhammad.shahzaib@synexiotechnologies.com', 'username' => 'muhammad_shahzaib', 'role' => 'Lead Gen'],
        ];

        foreach ($users as $key=>$agentData) {
            $user = User::updateOrCreate(
            [
                'email' => $agentData['email'],
            ],
            [
                'status_id'              => $status_id,
                'name'              => $agentData['name'],
                'username'          => $agentData['username'],
                'avatar_id'         => null,
                'gender'            => isset($agentData['gender']) ? $agentData['gender'] : 'M',
                'dob'               => now()->subYears(25)->format('Y-m-d'), // dummy DOB
                'phone'             => '+92' . fake()->numerify('3#########'), // dummy number
                'two_factor'        => null,
                'notification'      => null,
                'password'          => bcrypt('user@123'),
                'remember_token'    => Str::random(10),
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]);

            $user->syncRoles($agentData['role']);
        }
    }
}
