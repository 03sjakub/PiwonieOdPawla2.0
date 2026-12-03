document.addEventListener("DOMContentLoaded", function () {
    var quillPL = new Quill('#editorPL', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ 'header': '1'}, {'header': '2'}, { 'font': [] }],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                ['bold', 'italic', 'underline'],
                [{ 'align': [] }],
                ['link', 'blockquote', 'image'],
                ['clean']
            ]
        }
    });

    var quillEN = new Quill('#editorEN', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ 'header': '1'}, {'header': '2'}, { 'font': [] }],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                ['bold', 'italic', 'underline'],
                [{ 'align': [] }],
                ['link', 'blockquote', 'image'],
                ['clean']
            ]
        }
    });

    document.querySelector('#dodajProduktForm').addEventListener('submit', function () {
        document.querySelector('#descriptionPL').value = quillPL.root.innerHTML;
        document.querySelector('#descriptionEN').value = quillEN.root.innerHTML;
    });

});