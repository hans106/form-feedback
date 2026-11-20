import { supabase } from './index.js'

// DELETE
async function deleteStudent() {
    const { data, error } = await supabase
        .from('students')
        .delete()
        .eq('name', 'Budi')

    if (error) console.error('Delete error:', error)
    else console.log('Deleted:', data)
}

deleteStudent()
