import { supabase } from './index.js'

// UPDATE
async function updateStudent() {
    const { data, error } = await supabase
        .from('students')
        .update({ gpa: 3.9 })
        .eq('name', 'Andi')

    if (error) console.error('Update error:', error)
    else console.log('Updated:', data)
}

async function getStudents() {
    const { data, error } = await supabase
        .from('students')
        .select('*')

    if (error) console.error('Read error:', error)
    else console.log('Students:', data)
}

await updateStudent()
await getStudents()
