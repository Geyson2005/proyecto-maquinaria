import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { AutenticacionContexto, type AutenticacionContextoValor } from '../context/autenticacionContexto'
import { InicioSesionPagina } from '../pages/auth/InicioSesionPagina'

function renderInicioSesion(inicioSesion: AutenticacionContextoValor['inicioSesion']) {
  const contexto: AutenticacionContextoValor = {
    usuario: null,
    estado: 'sin_autenticar',
    inicioSesion,
    cerrarSesion: async () => {},
  }

  return render(
    <AutenticacionContexto.Provider value={contexto}>
      <MemoryRouter>
        <InicioSesionPagina />
      </MemoryRouter>
    </AutenticacionContexto.Provider>,
  )
}

describe('LoginPage', () => {
  it('valida los campos obligatorios antes de enviar', async () => {
    const inicioSesion = vi.fn<AutenticacionContextoValor['inicioSesion']>().mockResolvedValue(undefined)
    const usuario = userEvent.setup()
    renderInicioSesion(inicioSesion)

    await usuario.click(screen.getByRole('button', { name: /ingresar/i }))

    expect(await screen.findByText('El correo electrónico es obligatorio.')).toBeInTheDocument()
    expect(screen.getByText('La contraseña es obligatoria.')).toBeInTheDocument()
    expect(inicioSesion).not.toHaveBeenCalled()
  })

  it('envía las credenciales con el correo sin espacios', async () => {
    const inicioSesion = vi.fn<AutenticacionContextoValor['inicioSesion']>().mockResolvedValue(undefined)
    const usuario = userEvent.setup()
    renderInicioSesion(inicioSesion)

    await usuario.type(screen.getByLabelText(/correo electrónico/i), '  ana@example.test ')
    await usuario.type(screen.getByLabelText(/contraseña/i), 'Clave12345')
    await usuario.click(screen.getByRole('button', { name: /ingresar/i }))

    expect(inicioSesion).toHaveBeenCalledWith({ email: 'ana@example.test', password: 'Clave12345' })
  })

  it('muestra el mensaje de error cuando el inicio de sesión falla', async () => {
    const inicioSesion = vi
      .fn<AutenticacionContextoValor['inicioSesion']>()
      .mockRejectedValue(new Error('Credenciales incorrectas.'))
    const usuario = userEvent.setup()
    renderInicioSesion(inicioSesion)

    await usuario.type(screen.getByLabelText(/correo electrónico/i), 'ana@example.test')
    await usuario.type(screen.getByLabelText(/contraseña/i), 'Equivocada99')
    await usuario.click(screen.getByRole('button', { name: /ingresar/i }))

    expect(await screen.findByText('Credenciales incorrectas.')).toBeInTheDocument()
  })
})
