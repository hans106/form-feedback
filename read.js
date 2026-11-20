import { supabase } from './index.js'

// READ
async function getStudents() {
    const { data, error } = await supabase
        .from('students')
        .select('*')

    if (error) console.error('Read error:', error)
    else console.log('Students:', data)
}

getStudents()
