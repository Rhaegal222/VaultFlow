"""Inert C89 feasibility probe: only internally fabricated PDFs, no input files.

Requires locally available pypdf; not a VaultFlow dependency or CI entrypoint.
Not an arbitrary PDF sanitizer or a containment/complete-object-closure proof.
"""
from io import BytesIO
from pypdf import PdfReader, PdfWriter
from pypdf.generic import (
    ArrayObject, DecodedStreamObject, DictionaryObject, IndirectObject,
    NameObject, TextStringObject,
)

FORBIDDEN_KEYS = frozenset({
    '/EmbeddedFiles', '/EF', '/AF', '/Annots', '/AcroForm',
    '/OpenAction', '/AA', '/JS', '/JavaScript', '/RichMedia',
})
FORBIDDEN_TYPES = frozenset({
    '/Filespec', '/EmbeddedFile', '/FileAttachment', '/Launch',
    '/JavaScript', '/RichMedia',
})


def inspect_synthetic(data):
    if len(data) > 1024 * 1024:
        return False
    reader = PdfReader(BytesIO(data), strict=True)
    if reader.is_encrypted or reader.xref_objStm:
        return False  # compressed object tables not qualified in this probe
    refs = [(number, generation) for generation, entries in reader.xref.items()
            for number in entries if number != 0]
    if not 1 <= len(refs) <= 128:
        return False
    budget = 4096

    def check(value, depth=0):
        nonlocal budget
        budget -= 1
        if budget < 0 or depth > 16:
            return False
        if isinstance(value, IndirectObject):
            return (value.idnum, value.generation) in refset
        if isinstance(value, DictionaryObject):
            for key, child in value.items():
                if key in FORBIDDEN_KEYS:
                    return False
                if key in ('/Type', '/Subtype', '/S') and isinstance(child, NameObject) and child in FORBIDDEN_TYPES:
                    return False
                if not check(child, depth + 1):
                    return False
        elif isinstance(value, ArrayObject):
            return all(check(child, depth + 1) for child in value)
        return True

    refset = set(refs)
    return check(reader.trailer) and all(
        check(reader.get_object(IndirectObject(number, generation, reader)))
        for number, generation in refs
    )


def fabricate(case):
    writer = PdfWriter()
    page = writer.add_blank_page(width=595, height=842)
    if case == 'named_attachment':
        writer.add_attachment('synthetic.txt', b'fabricated marker')
    elif case == 'orphan_filespec':
        writer._add_object(DictionaryObject({NameObject('/Type'): NameObject('/Filespec')}))
    elif case == 'orphan_embedded_stream':
        stream = DecodedStreamObject()
        stream.set_data(b'fabricated marker')
        stream[NameObject('/Type')] = NameObject('/EmbeddedFile')
        writer._add_object(stream)
    elif case == 'associated_file':
        writer.root_object[NameObject('/AF')] = ArrayObject()
    elif case == 'annotation':
        page[NameObject('/Annots')] = ArrayObject()
    elif case == 'form':
        writer.root_object[NameObject('/AcroForm')] = DictionaryObject()
    elif case == 'open_action':
        writer.root_object[NameObject('/OpenAction')] = DictionaryObject({NameObject('/S'): NameObject('/JavaScript')})
    elif case == 'orphan_plain_stream':
        stream = DecodedStreamObject()
        stream.set_data(b'fabricated marker')
        writer._add_object(stream)
    elif case == 'ordinary_metadata':
        writer.add_metadata({'/Title': 'Fabricated technical document'})
    elif case == 'custom_string':
        writer.root_object[NameObject('/Synthetic')] = TextStringObject('fabricated marker')
    elif case != 'blank':
        raise ValueError('Unknown fixed case')
    output = BytesIO()
    writer.write(output)
    return output.getvalue()


if __name__ == '__main__':
    expected = {
        'blank': True, 'ordinary_metadata': True,
        'named_attachment': False, 'orphan_filespec': False,
        'orphan_embedded_stream': False, 'associated_file': False,
        'annotation': False, 'form': False, 'open_action': False,
        # Intentional negative capability observations, NOT accepted security cases.
        'orphan_plain_stream': True, 'custom_string': True,
    }
    for case, allowed in expected.items():
        actual = inspect_synthetic(fabricate(case))
        if actual != allowed:
            raise AssertionError('Unexpected fixed synthetic outcome: ' + case)
    print(f'{len(expected)}/{len(expected)} expected synthetic outcomes; 2 known residuals')
