import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { AuthContext, type AuthContextValue } from '../context/auth-context'
import { LoginPage } from '../pages/auth/LoginPage'

function renderLogin(login: AuthContextValue['login']) {
  const context: AuthContextValue = {
    user: null,
    status: 'unauthenticated',
    login,
    logout: async () => {},
  }

  return render(
    <AuthContext.Provider value={context}>
      <MemoryRouter>
        <LoginPage />
      </MemoryRouter>
    </AuthContext.Provider>,
  )
}

describe('LoginPage', () => {
  it('valida los campos obligatorios antes de enviar', async () => {
    const login = vi.fn<AuthContextValue['login']>().mockResolvedValue(undefined)
    const user = userEvent.setup()
    renderLogin(login)

    await user.click(screen.getByRole('button', { name: /ingresar/i }))

    expect(await screen.findByText('El correo electrónico es obligatorio.')).toBeInTheDocument()
    expect(screen.getByText('La contraseña es obligatoria.')).toBeInTheDocument()
    expect(login).not.toHaveBeenCalled()
  })

  it('envía las credenciales con el correo sin espacios', async () => {
    const login = vi.fn<AuthContextValue['login']>().mockResolvedValue(undefined)
    const user = userEvent.setup()
    renderLogin(login)

    await user.type(screen.getByLabelText(/correo electrónico/i), '  ana@example.test ')
    await user.type(screen.getByLabelText(/contraseña/i), 'Clave12345')
    await user.click(screen.getByRole('button', { name: /ingresar/i }))

    expect(login).toHaveBeenCalledWith({ email: 'ana@example.test', password: 'Clave12345' })
  })

  it('muestra el mensaje de error cuando el inicio de sesión falla', async () => {
    const login = vi
      .fn<AuthContextValue['login']>()
      .mockRejectedValue(new Error('Credenciales incorrectas.'))
    const user = userEvent.setup()
    renderLogin(login)

    await user.type(screen.getByLabelText(/correo electrónico/i), 'ana@example.test')
    await user.type(screen.getByLabelText(/contraseña/i), 'Equivocada99')
    await user.click(screen.getByRole('button', { name: /ingresar/i }))

    expect(await screen.findByText('Credenciales incorrectas.')).toBeInTheDocument()
  })
})