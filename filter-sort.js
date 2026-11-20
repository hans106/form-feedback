import { supabase } from './index.js'

// SORT: gpa > 3.7, urut dari tertinggi
async function sortStudents() {
    const { data, error } = await supabase
        .from('students')
        .select('*')
        .gt('gpa', 3.7)
        .order('gpa', { ascending: false })

    if (error) console.error('Sort error:', error)
    else console.log('Sort (gpa > 3.7):', data)
}

// FILTER: cari 1 siswa bernama Andi
async function filterStudent() {
    const { data, error } = await supabase
        .from('students')
        .select('*')
        .eq('name', 'Andi')
        .single()

    if (error) console.error('Filter error:', error)
    else console.log('Filter (Andi):', data)
}

await sortStudents()
await filterStudent()
