import { supabase } from './index.js'

// CREATE
async function insertStudent() {
    const { data, error } = await supabase
        .from('students')
        .insert([
            { name: 'Andi', major: 'Informatika', gpa: 3.8 },
            { name: 'Budi', major: 'Sistem Informasi', gpa: 3.6 },
        ])
        .select()

    if (error) console.error('Insert error:', error)
    else console.log('Data inserted:', data)
}

insertStudent()
